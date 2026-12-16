<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegisterShopRequest;
use App\Models\ApiToken;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\CatalogSyncService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShopRegistrationController extends Controller
{
    public function __construct(private readonly CatalogSyncService $catalogSyncService) {}

    public function store(RegisterShopRequest $request): JsonResponse
    {
        $data = $request->validated();
        $plan = Plan::query()->where('is_active', true)->findOrFail($data['plan_id']);

        $result = DB::transaction(function () use ($request, $data, $plan): array {
            $owner = User::create([
                'name' => $data['owner']['name'],
                'email' => $data['owner']['email'],
                'password' => $data['owner']['password'],
            ]);

            $shopName = $data['shop']['name'];
            $shopTypeId = $data['shop']['shop_type_id'] ?? $data['shop_type_id'] ?? null;
            $shop = Shop::create([
                'owner_user_id' => $owner->id,
                'shop_type_id' => $shopTypeId !== null ? (int) $shopTypeId : null,
                'name' => $shopName,
                'slug' => $data['shop']['slug'] ?? $this->uniqueSlug($shopName),
                'email' => $data['shop']['email'] ?? null,
                'phone' => $data['shop']['phone'] ?? null,
                'address' => $data['shop']['address'] ?? null,
                'city' => $data['shop']['city'] ?? null,
                'status' => 'active',
            ]);

            $shop->users()->attach($owner->id, [
                'role' => 'owner',
                'status' => 'active',
            ]);

            $catalogImport = null;
            if ($shopTypeId !== null && (bool) ($data['import_starter_catalog'] ?? true)) {
                $catalogImport = $this->catalogSyncService->importGlobalCatalogForShop($shop, (int) $shopTypeId);
            }

            $isFreeOrTrial = $plan->is_trial || (float) $plan->price <= 0;

            if ($isFreeOrTrial) {
                $startsAt = today();
                $endsAt = $startsAt->copy()->addDays($plan->duration_days);

                $subscription = Subscription::create([
                    'shop_id' => $shop->id,
                    'plan_id' => $plan->id,
                    'status' => $plan->is_trial ? 'trial' : 'active',
                    'price' => $plan->price,
                    'starts_at' => $startsAt->toDateString(),
                    'ends_at' => $endsAt->toDateString(),
                    'trial_ends_at' => $plan->is_trial ? $endsAt->toDateString() : null,
                    'subscribed_at' => now(),
                    'notes' => $data['payment_notes'] ?? null,
                ]);

                $paymentPayload = null;
            } else {
                $subscription = Subscription::create([
                    'shop_id' => $shop->id,
                    'plan_id' => $plan->id,
                    'status' => 'pending',
                    'price' => $plan->price,
                    'notes' => $data['payment_notes'] ?? null,
                ]);

                $screenshotPath = null;

                if ($request->hasFile('payment_screenshot')) {
                    $screenshotPath = $request->file('payment_screenshot')->store('subscription-payments', 'local');
                }

                $payment = SubscriptionPayment::create([
                    'subscription_id' => $subscription->id,
                    'shop_id' => $shop->id,
                    'plan_id' => $plan->id,
                    'user_id' => $owner->id,
                    'payment_method' => $data['payment_method'],
                    'status' => 'pending',
                    'amount' => $plan->price,
                    'reference_no' => $data['payment_reference'] ?? null,
                    'screenshot_path' => $screenshotPath,
                    'notes' => $data['payment_notes'] ?? null,
                ]);

                $paymentPayload = $this->transformPayment($payment);
            }

            $plainToken = $this->createPlainToken($owner, $data['device_name'] ?? 'shop-registration');

            return [
                'shop' => $shop->load('owner'),
                'owner' => $owner->load('shops'),
                'subscription' => $subscription->load('plan'),
                'payment' => $paymentPayload,
                'catalog_import' => $catalogImport,
                'token_type' => 'Bearer',
                'access_token' => $plainToken,
            ];
        });

        return ApiResponse::success('Shop registered and subscription request submitted.', $result, 201);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        $counter = 2;

        while (Shop::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function createPlainToken(User $user, string $name): string
    {
        $plainToken = Str::random(64);

        ApiToken::create([
            'user_id' => $user->id,
            'name' => $name,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(30),
        ]);

        return $plainToken;
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPayment(SubscriptionPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'amount' => $payment->amount,
            'reference_no' => $payment->reference_no,
            'screenshot_file' => $payment->screenshot_path ? basename($payment->screenshot_path) : null,
            'screenshot_url' => $payment->screenshot_path
                ? route('api.shops.subscription.payments.screenshot', ['shop' => $payment->shop_id, 'payment' => $payment->id])
                : null,
            'notes' => $payment->notes,
        ];
    }
}
