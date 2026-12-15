<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreSubscriptionPaymentRequest;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShopSubscriptionController extends Controller
{
    public function show(Request $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        $subscription = $shop->subscriptions()
            ->with([
                'plan',
                'payments' => fn ($query) => $query->latest()->with('reviewer:id,name,email'),
            ])
            ->latest()
            ->first();

        if (! $subscription) {
            return ApiResponse::error('No subscription found for this shop.', 404);
        }

        $subscriptionData = $subscription->toArray();
        $subscriptionData['payments'] = $subscription->payments
            ->map(fn (SubscriptionPayment $payment) => $this->transformPayment($payment))
            ->values()
            ->all();

        return ApiResponse::success('Subscription fetched.', [
            'subscription' => $subscriptionData,
            'used_one_time_plan_ids' => $this->usedOneTimePlanIds($shop),
            'available_plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('price')
                ->get(),
        ]);
    }

    public function storePayment(StoreSubscriptionPaymentRequest $request, Shop $shop): JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if (! $this->isShopOwner($request, $shop)) {
            return ApiResponse::error('Only the shop owner can submit subscription payments.', 403);
        }

        /** @var Subscription|null $subscription */
        $subscription = $shop->subscriptions()->with('plan')->latest('id')->first();

        if (! $subscription) {
            return ApiResponse::error('No subscription found for this shop.', 404);
        }

        $data = $request->validated();

        /** @var Plan|null $targetPlan */
        $targetPlan = ! empty($data['plan_id'])
            ? Plan::query()->where('is_active', true)->find($data['plan_id'])
            : $subscription->plan;

        if (! $targetPlan) {
            return ApiResponse::error('Selected plan is not available.', 422);
        }

        if ($targetPlan->is_one_time && in_array((int) $targetPlan->id, $this->usedOneTimePlanIds($shop), true)) {
            return ApiResponse::error('This one-time plan has already been used. Please select another plan.', 422);
        }

        $isFreeOrTrial = $targetPlan->is_trial || (float) $targetPlan->price <= 0;

        if ($isFreeOrTrial) {
            $activeSubscription = DB::transaction(function () use ($shop, $subscription, $targetPlan, $data): Subscription {
                $startsAt = today();
                $endsAt = $startsAt->copy()->addDays($targetPlan->duration_days);

                if ((int) $targetPlan->id !== (int) $subscription->plan_id) {
                    return Subscription::create([
                        'shop_id' => $shop->id,
                        'plan_id' => $targetPlan->id,
                        'status' => $targetPlan->is_trial ? 'trial' : 'active',
                        'price' => $targetPlan->price,
                        'starts_at' => $startsAt->toDateString(),
                        'ends_at' => $endsAt->toDateString(),
                        'trial_ends_at' => $targetPlan->is_trial ? $endsAt->toDateString() : null,
                        'subscribed_at' => now(),
                        'notes' => $data['notes'] ?? null,
                    ]);
                }

                $subscription->update([
                    'status' => $targetPlan->is_trial ? 'trial' : 'active',
                    'price' => $targetPlan->price,
                    'starts_at' => $startsAt->toDateString(),
                    'ends_at' => $endsAt->toDateString(),
                    'trial_ends_at' => $targetPlan->is_trial ? $endsAt->toDateString() : null,
                    'subscribed_at' => now(),
                    'notes' => $data['notes'] ?? $subscription->notes,
                ]);

                return $subscription;
            });

            return ApiResponse::success('Subscription activated.', [
                'payment' => null,
                'subscription' => $activeSubscription->fresh('plan'),
            ], 201);
        }

        [$targetSubscription, $payment] = DB::transaction(function () use ($request, $shop, $subscription, $targetPlan, $data): array {
            $path = null;

            if ($request->hasFile('payment_screenshot')) {
                $path = $request->file('payment_screenshot')->store('subscription-payments', 'local');
            }

            if ((int) $targetPlan->id !== (int) $subscription->plan_id) {
                $targetSubscription = Subscription::create([
                    'shop_id' => $shop->id,
                    'plan_id' => $targetPlan->id,
                    'status' => 'pending',
                    'price' => $targetPlan->price,
                    'notes' => $data['notes'] ?? null,
                ]);
            } else {
                $subscriptionUpdates = [
                    'notes' => $data['notes'] ?? $subscription->notes,
                ];

                if ($subscription->status !== 'active') {
                    $subscriptionUpdates['status'] = 'pending';
                }

                $subscription->update($subscriptionUpdates);
                $targetSubscription = $subscription;
            }

            $payment = SubscriptionPayment::create([
                'subscription_id' => $targetSubscription->id,
                'shop_id' => $shop->id,
                'plan_id' => $targetPlan->id,
                'user_id' => $request->user()->id,
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
                'amount' => $targetPlan->price,
                'reference_no' => $data['reference_no'] ?? null,
                'screenshot_path' => $path,
                'notes' => $data['notes'] ?? null,
            ]);

            return [$targetSubscription, $payment];
        });

        return ApiResponse::success('Subscription payment submitted.', [
            'payment' => $this->transformPayment($payment->fresh(['plan', 'reviewer'])),
            'subscription' => $targetSubscription->fresh('plan'),
        ], 201);
    }

    public function downloadScreenshot(Request $request, Shop $shop, SubscriptionPayment $payment): StreamedResponse|JsonResponse
    {
        if (! $this->canAccessShop($request, $shop)) {
            return ApiResponse::error('You cannot access this shop.', 403);
        }

        if ((int) $payment->shop_id !== (int) $shop->id || ! $payment->screenshot_path) {
            return ApiResponse::error('Screenshot not found.', 404);
        }

        if (Storage::disk('local')->exists($payment->screenshot_path)) {
            return Storage::disk('local')->download($payment->screenshot_path);
        }

        if (Storage::disk('public')->exists($payment->screenshot_path)) {
            return Storage::disk('public')->download($payment->screenshot_path);
        }

        return ApiResponse::error('Screenshot not found.', 404);
    }

    /**
     * @return list<int>
     */
    private function usedOneTimePlanIds(Shop $shop): array
    {
        $shopIds = $shop->owner_user_id
            ? Shop::query()->where('owner_user_id', $shop->owner_user_id)->pluck('id')->push($shop->id)->unique()->all()
            : [$shop->id];

        return Subscription::query()
            ->whereIn('shop_id', $shopIds)
            ->whereHas('plan', fn ($query) => $query->where('is_one_time', true))
            ->distinct()
            ->pluck('plan_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function canAccessShop(Request $request, Shop $shop): bool
    {
        return $shop->status === 'active'
            && $shop->users()
                ->whereKey($request->user()->id)
                ->wherePivot('status', 'active')
                ->exists();
    }

    private function isShopOwner(Request $request, Shop $shop): bool
    {
        if ((int) $request->user()->id === (int) $shop->owner_user_id) {
            return true;
        }

        return $shop->users()
            ->whereKey($request->user()->id)
            ->wherePivot('role', 'owner')
            ->wherePivot('status', 'active')
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPayment(SubscriptionPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'subscription_id' => $payment->subscription_id,
            'shop_id' => $payment->shop_id,
            'plan_id' => $payment->plan_id,
            'payment_method' => $payment->payment_method,
            'status' => $payment->status,
            'amount' => $payment->amount,
            'reference_no' => $payment->reference_no,
            'screenshot_file' => $payment->screenshot_path ? basename($payment->screenshot_path) : null,
            'screenshot_url' => $payment->screenshot_path
                ? route('api.shops.subscription.payments.screenshot', ['shop' => $payment->shop_id, 'payment' => $payment->id])
                : null,
            'notes' => $payment->notes,
            'admin_note' => $payment->admin_note,
            'reviewed_at' => $payment->reviewed_at,
            'reviewer' => $payment->relationLoaded('reviewer') ? $payment->reviewer : null,
            'created_at' => $payment->created_at,
        ];
    }
}
