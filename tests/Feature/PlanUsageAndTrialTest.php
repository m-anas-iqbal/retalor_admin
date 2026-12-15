<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanUsageAndTrialTest extends TestCase
{
    use RefreshDatabase;

    public function test_seven_day_free_trial_shop_registration_activates_immediately_without_payment(): void
    {
        $trialPlan = Plan::create([
            'name' => '7-Day Free Trial',
            'slug' => '7-day-free-trial',
            'description' => 'Try Retalors free for 7 days',
            'price' => 0,
            'duration_days' => 7,
            'duration_label' => '7 Days',
            'max_shops' => 1,
            'max_users' => 2,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => true,
        ]);

        $response = $this->postJson('/api/shops/register', [
            'shop' => [
                'name' => 'Ali Kiryana Store',
                'city' => 'Lahore',
            ],
            'owner' => [
                'name' => 'Ali Khan',
                'email' => 'ali@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $trialPlan->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subscription.status', 'trial')
            ->assertJsonPath('data.payment', null);

        $this->assertDatabaseHas('subscriptions', [
            'plan_id' => $trialPlan->id,
            'status' => 'trial',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(7)->toDateString(),
            'trial_ends_at' => today()->addDays(7)->toDateString(),
        ]);

        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_one_time_plan_cannot_be_redeemed_a_second_time_by_same_shop_or_owner(): void
    {
        $trialPlan = Plan::create([
            'name' => '7-Day Free Trial',
            'slug' => '7-day-trial',
            'price' => 0,
            'duration_days' => 7,
            'duration_label' => '7 Days',
            'max_shops' => 2,
            'max_users' => 2,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => true,
        ]);

        $monthlyPlan = Plan::create([
            'name' => 'Monthly Pro',
            'slug' => 'monthly-pro',
            'price' => 2500,
            'duration_days' => 30,
            'duration_label' => '1 Month',
            'max_shops' => 2,
            'max_users' => 5,
            'is_active' => true,
            'is_trial' => false,
            'is_one_time' => false,
        ]);

        $registerResponse = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Bilal Mart'],
            'owner' => [
                'name' => 'Bilal',
                'email' => 'bilal@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $trialPlan->id,
        ])->assertCreated();

        $token = $registerResponse->json('data.access_token');
        $shopId = $registerResponse->json('data.shop.id');

        $this->withToken($token)
            ->getJson("/api/shops/{$shopId}/subscription")
            ->assertOk()
            ->assertJsonPath('data.used_one_time_plan_ids.0', $trialPlan->id)
            ->assertJsonCount(2, 'data.available_plans');

        $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/subscription/payments", [
                'plan_id' => $trialPlan->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This one-time plan has already been used. Please select another plan.');

        // Also blocked on a second shop owned by the same owner
        $shop = Shop::findOrFail($shopId);
        $secondShop = Shop::create([
            'owner_user_id' => $shop->owner_user_id,
            'name' => 'Bilal Mart Branch 2',
            'slug' => 'bilal-mart-branch-2',
            'status' => 'active',
        ]);
        $secondShop->users()->attach($shop->owner_user_id, ['role' => 'owner', 'status' => 'active']);
        $secondShop->subscriptions()->create([
            'plan_id' => $monthlyPlan->id,
            'status' => 'active',
            'price' => $monthlyPlan->price,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(30)->toDateString(),
        ]);

        $this->withToken($token)
            ->postJson("/api/shops/{$secondShop->id}/subscription/payments", [
                'plan_id' => $trialPlan->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This one-time plan has already been used. Please select another plan.');
    }

    public function test_paid_monthly_and_two_month_plans_still_work_cleanly(): void
    {
        $oneMonthPlan = Plan::create([
            'name' => '1 Month Plan',
            'slug' => 'one-month-plan',
            'price' => 2000,
            'duration_days' => 30,
            'duration_label' => '1 Month',
            'max_shops' => 1,
            'max_users' => 3,
            'is_active' => true,
            'is_trial' => false,
            'is_one_time' => false,
        ]);

        $twoMonthPlan = Plan::create([
            'name' => '2 Months Plan',
            'slug' => 'two-months-plan',
            'price' => 3600,
            'duration_days' => 60,
            'duration_label' => '2 Months',
            'max_shops' => 1,
            'max_users' => 5,
            'is_active' => true,
            'is_trial' => false,
            'is_one_time' => false,
        ]);

        $this->assertSame('1 Month', $oneMonthPlan->formattedDuration());
        $this->assertSame('2 Months', $twoMonthPlan->formattedDuration());

        $registerResponse = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Usman Traders'],
            'owner' => [
                'name' => 'Usman',
                'email' => 'usman@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $oneMonthPlan->id,
            'payment_method' => 'cash',
            'payment_notes' => 'Cash handed to sales rep',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('data.subscription.status', 'pending')
            ->assertJsonPath('data.payment.payment_method', 'cash')
            ->assertJsonPath('data.payment.status', 'pending');

        $token = $registerResponse->json('data.access_token');
        $shopId = $registerResponse->json('data.shop.id');

        $upgradeResponse = $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/subscription/payments", [
                'plan_id' => $twoMonthPlan->id,
                'payment_method' => 'cash',
                'notes' => 'Upgrading to 2 months',
            ]);

        $upgradeResponse->assertCreated()
            ->assertJsonPath('data.subscription.plan.id', $twoMonthPlan->id)
            ->assertJsonPath('data.payment.amount', '3600.00');
    }
}
