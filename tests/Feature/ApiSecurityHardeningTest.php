<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function loginToken(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'test',
        ]);

        $response->assertOk();

        return (string) $response->json('data.access_token');
    }

    public function test_unprotected_api_users_endpoint_is_removed(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $token = $this->loginToken($user);

        $this->withToken($token)
            ->getJson('/api/users')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_update_me_cannot_bypass_password_change(): void
    {
        $user = User::factory()->create(['password' => 'password']);
        $token = $this->loginToken($user);

        $this->withToken($token)
            ->putJson('/api/me', [
                'name' => 'Updated User',
                'password' => 'hacked12345',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_deactivated_employee_and_inactive_shop_are_blocked(): void
    {
        $owner = User::factory()->create(['password' => 'password']);
        $staff = User::factory()->create(['password' => 'password']);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Active Shop',
            'slug' => 'active-shop',
            'status' => 'active',
        ]);
        $shop->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);
        $shop->users()->attach($staff->id, ['role' => 'staff', 'status' => 'inactive']);

        $staffToken = $this->loginToken($staff);

        $this->withToken($staffToken)
            ->getJson('/api/shops/'.$shop->id.'/products')
            ->assertForbidden();

        $shop->update(['status' => 'inactive']);
        $ownerToken = $this->loginToken($owner);

        $this->withToken($ownerToken)
            ->getJson('/api/shops/'.$shop->id.'/products')
            ->assertForbidden();
    }

    public function test_expired_subscription_blocks_operations_but_allows_renewal(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['password' => 'password']);
        $staff = User::factory()->create(['password' => 'password']);
        $plan = Plan::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price' => 2500,
            'duration_days' => 30,
            'max_shops' => 1,
            'max_users' => 5,
            'is_active' => true,
        ]);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Renewal Shop',
            'slug' => 'renewal-shop',
            'status' => 'active',
        ]);
        $shop->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);
        $shop->users()->attach($staff->id, ['role' => 'staff', 'status' => 'active']);

        Subscription::create([
            'shop_id' => $shop->id,
            'plan_id' => $plan->id,
            'status' => 'expired',
            'price' => $plan->price,
            'starts_at' => now()->subDays(40)->toDateString(),
            'ends_at' => now()->subDays(10)->toDateString(),
        ]);

        $ownerToken = $this->loginToken($owner);
        $staffToken = $this->loginToken($staff);

        $this->withToken($ownerToken)
            ->getJson('/api/shops/'.$shop->id.'/products')
            ->assertForbidden();

        $this->withToken($ownerToken)
            ->getJson('/api/shops/'.$shop->id.'/subscription')
            ->assertOk();

        // Staff cannot submit subscription payment
        $this->withToken($staffToken)
            ->postJson('/api/shops/'.$shop->id.'/subscription/payments', [
                'payment_method' => 'cash',
                'reference_no' => 'STAFF-TRY',
            ])
            ->assertForbidden();

        // Owner can submit IBFT renewal payment stored privately
        $paymentResponse = $this->withToken($ownerToken)
            ->post('/api/shops/'.$shop->id.'/subscription/payments', [
                'payment_method' => 'ibft',
                'reference_no' => 'RENEW-001',
                'payment_screenshot' => UploadedFile::fake()->image('renewal.png'),
            ], ['Accept' => 'application/json']);

        $paymentResponse->assertCreated();
        $paymentId = $paymentResponse->json('data.payment.id');
        Storage::disk('local')->assertExists('subscription-payments/'.$paymentResponse->json('data.payment.screenshot_file'));

        // Authenticated shop member can download screenshot
        $this->withToken($ownerToken)
            ->get('/api/shops/'.$shop->id.'/subscription/payments/'.$paymentId.'/screenshot')
            ->assertOk();
    }

    public function test_early_renewal_keeps_active_subscription_and_extends_from_ends_at(): void
    {
        $admin = Admin::factory()->create();
        $owner = User::factory()->create(['password' => 'password']);
        $plan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 5000,
            'duration_days' => 30,
            'max_shops' => 1,
            'max_users' => 10,
            'is_active' => true,
        ]);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Early Renew Shop',
            'slug' => 'early-renew-shop',
            'status' => 'active',
        ]);
        $shop->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);

        $existingEndsAt = now()->startOfDay()->addDays(10);
        $subscription = Subscription::create([
            'shop_id' => $shop->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'price' => $plan->price,
            'starts_at' => now()->subDays(20)->toDateString(),
            'ends_at' => $existingEndsAt->toDateString(),
        ]);

        $ownerToken = $this->loginToken($owner);

        $paymentResponse = $this->withToken($ownerToken)
            ->postJson('/api/shops/'.$shop->id.'/subscription/payments', [
                'payment_method' => 'cash',
                'reference_no' => 'EARLY-01',
            ]);

        $paymentResponse->assertCreated()
            ->assertJsonPath('data.subscription.status', 'active');

        $payment = SubscriptionPayment::findOrFail($paymentResponse->json('data.payment.id'));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.subscription-payments.approve', $payment), [
                'admin_note' => 'Verified early renewal',
            ])
            ->assertRedirect(route('admin.subscription-payments.index'));

        $this->assertSame(
            $existingEndsAt->copy()->addDays(30)->toDateString(),
            $subscription->fresh()->ends_at->toDateString()
        );

        // Re-approving the already-approved payment must be blocked and not extend ends_at again
        $this->actingAs($admin, 'admin')
            ->post(route('admin.subscription-payments.approve', $payment), [
                'admin_note' => 'Duplicate attempt',
            ])
            ->assertRedirect(route('admin.subscription-payments.index'))
            ->assertSessionHasErrors('payment');

        $this->assertSame(
            $existingEndsAt->copy()->addDays(30)->toDateString(),
            $subscription->fresh()->ends_at->toDateString()
        );
    }
}
