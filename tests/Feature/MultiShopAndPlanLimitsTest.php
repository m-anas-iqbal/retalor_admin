<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Shop;
use App\Models\ShopInvestor;
use App\Models\ShopInvestorDailyEarning;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiShopAndPlanLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_max_shops_limit_allows_second_shop_under_shared_plan_and_blocks_third(): void
    {
        $plan = Plan::create([
            'name' => 'Business 2-Shop',
            'slug' => 'business-2-shop',
            'price' => 4500,
            'duration_days' => 30,
            'duration_label' => '1 Month',
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => false,
        ]);

        $registerResponse = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Main Branch'],
            'owner' => [
                'name' => 'Owner One',
                'email' => 'owner1@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $plan->id,
        ])->assertCreated();

        $token = $registerResponse->json('data.access_token');

        $secondShopResponse = $this->withToken($token)
            ->postJson('/api/shops', [
                'name' => 'Branch Two',
                'city' => 'Karachi',
            ])
            ->assertCreated()
            ->assertJsonPath('data.shop.name', 'Branch Two')
            ->assertJsonPath('data.shop.pivot.role', 'owner')
            ->assertJsonPath('data.shop_quota.used_shops', 2)
            ->assertJsonPath('data.shop_quota.remaining_shops', 0);

        $secondShopId = $secondShopResponse->json('data.shop.id');

        // Shop #2 can access operational APIs via owner's shared active subscription
        $this->withToken($token)
            ->getJson("/api/shops/{$secondShopId}/products")
            ->assertOk();

        // Shop #3 is blocked by max_shops = 2
        $this->withToken($token)
            ->postJson('/api/shops', [
                'name' => 'Branch Three',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Your plan allows up to 2 shop(s). Upgrade your plan to add more.');
    }

    public function test_max_investors_zero_blocks_adding_and_limit_two_enforces_cap(): void
    {
        $noInvestorPlan = Plan::create([
            'name' => 'Starter No Investors',
            'slug' => 'starter-no-investors',
            'price' => 0,
            'duration_days' => 30,
            'max_shops' => 1,
            'max_users' => 3,
            'max_investors' => 0,
            'allow_investor_view' => false,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => false,
        ]);

        $registerA = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Shop A'],
            'owner' => [
                'name' => 'Owner A',
                'email' => 'ownera@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $noInvestorPlan->id,
        ])->assertCreated();

        $tokenA = $registerA->json('data.access_token');
        $shopAId = $registerA->json('data.shop.id');

        $this->withToken($tokenA)
            ->postJson("/api/shops/{$shopAId}/investors", [
                'name' => 'Blocked Investor',
                'payout_type' => 'percentage',
                'payout_value' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Investors are not enabled on your current plan. Upgrade to add investors.');

        $twoInvestorPlan = Plan::create([
            'name' => 'Pro 2 Investors',
            'slug' => 'pro-2-investors',
            'price' => 0,
            'duration_days' => 30,
            'max_shops' => 1,
            'max_users' => 3,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => false,
        ]);

        $registerB = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Shop B'],
            'owner' => [
                'name' => 'Owner B',
                'email' => 'ownerb@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $twoInvestorPlan->id,
        ])->assertCreated();

        $tokenB = $registerB->json('data.access_token');
        $shopBId = $registerB->json('data.shop.id');

        $this->withToken($tokenB)
            ->postJson("/api/shops/{$shopBId}/investors", [
                'name' => 'Investor 1',
                'payout_type' => 'percentage',
                'payout_value' => 10,
            ])
            ->assertCreated();

        $this->withToken($tokenB)
            ->postJson("/api/shops/{$shopBId}/investors", [
                'name' => 'Investor 2',
                'payout_type' => 'percentage',
                'payout_value' => 15,
            ])
            ->assertCreated();

        $this->withToken($tokenB)
            ->postJson("/api/shops/{$shopBId}/investors", [
                'name' => 'Investor 3',
                'payout_type' => 'percentage',
                'payout_value' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Your plan investor limit (2) has been reached.');
    }

    public function test_investor_portal_dashboard_respects_allow_investor_view_and_scopes_reports(): void
    {
        $planAllowed = Plan::create([
            'name' => 'Pro Portal',
            'slug' => 'pro-portal',
            'price' => 0,
            'duration_days' => 30,
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 5,
            'allow_investor_view' => true,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => false,
        ]);

        $register = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Portal Shop'],
            'owner' => [
                'name' => 'Portal Owner',
                'email' => 'portal-owner@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $planAllowed->id,
        ])->assertCreated();

        $ownerToken = $register->json('data.access_token');
        $shopId = $register->json('data.shop.id');

        $inv1Response = $this->withToken($ownerToken)
            ->postJson("/api/shops/{$shopId}/investors", [
                'name' => 'Ali Investor',
                'email' => 'ali.investor@example.com',
                'password' => 'secret1234',
                'payout_type' => 'percentage',
                'payout_value' => 20,
            ])
            ->assertCreated();

        $inv1Id = $inv1Response->json('data.investor.id');

        $inv2 = ShopInvestor::create([
            'shop_id' => $shopId,
            'name' => 'Other Investor',
            'payout_type' => 'fixed_amount',
            'payout_value' => 500,
            'status' => 'active',
        ]);

        ShopInvestorDailyEarning::create([
            'shop_id' => $shopId,
            'shop_investor_id' => $inv1Id,
            'report_date' => today()->toDateString(),
            'total_sales' => 10000,
            'operating_expenses' => 2000,
            'investor_expenses' => 2100,
            'profit_before_investor_payout' => 8000,
            'total_expenses' => 4100,
            'net_profit' => 5900,
            'payout_type' => 'percentage',
            'payout_value' => 20,
            'payout_amount' => 1600,
            'status' => 'generated',
        ]);

        ShopInvestorDailyEarning::create([
            'shop_id' => $shopId,
            'shop_investor_id' => $inv2->id,
            'report_date' => today()->toDateString(),
            'total_sales' => 10000,
            'operating_expenses' => 2000,
            'investor_expenses' => 2100,
            'profit_before_investor_payout' => 8000,
            'total_expenses' => 4100,
            'net_profit' => 5900,
            'payout_type' => 'fixed_amount',
            'payout_value' => 500,
            'payout_amount' => 500,
            'status' => 'generated',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'ali.investor@example.com',
            'password' => 'secret1234',
        ])->assertOk();

        $investorToken = $loginResponse->json('data.access_token');
        $loginResponse->assertJsonCount(1, 'data.investor_profiles');

        // Allowed when plan.allow_investor_view = true; strictly scoped to own reports
        $this->withToken($investorToken)
            ->getJson('/api/investor/dashboard')
            ->assertOk()
            ->assertJsonCount(1, 'data.investments')
            ->assertJsonPath('data.investments.0.total_payout', 1600)
            ->assertJsonCount(1, 'data.recent_reports')
            ->assertJsonPath('data.recent_reports.0.shop_investor_id', $inv1Id);

        // Blocked (403) when plan.allow_investor_view = false
        $planAllowed->update(['allow_investor_view' => false]);

        $this->withToken($investorToken)
            ->getJson('/api/investor/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('message', "Investor view is not enabled on this shop's plan.");
    }
}
