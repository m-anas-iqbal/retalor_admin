<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManualPlanAssignTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);
    }

    public function test_admin_can_view_assign_plan_form(): void
    {
        $admin = $this->createAdmin();
        $user = User::create([
            'name' => 'Shop Owner',
            'email' => 'owner@example.com',
            'password' => 'password123',
        ]);

        Plan::create([
            'name' => 'Monthly Pro',
            'slug' => 'monthly-pro',
            'price' => 2500,
            'duration_days' => 30,
            'duration_label' => '1 Month',
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.assign-plan', $user))
            ->assertOk()
            ->assertSee('Shop Owner');
    }

    public function test_admin_can_assign_plan_to_existing_shopowner_shop_with_auto_ends_at(): void
    {
        $admin = $this->createAdmin();
        $user = User::create([
            'name' => 'Tariq',
            'email' => 'tariq@example.com',
            'password' => 'password123',
        ]);

        $shop = Shop::create([
            'owner_user_id' => $user->id,
            'name' => 'Tariq General Store',
            'slug' => 'tariq-general-store',
            'status' => 'active',
        ]);
        $shop->users()->attach($user->id, ['role' => 'owner', 'status' => 'active']);

        $plan = Plan::create([
            'name' => '2 Months Growth',
            'slug' => 'two-months-growth',
            'price' => 4500,
            'duration_days' => 60,
            'duration_label' => '2 Months',
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 3,
            'allow_investor_view' => true,
            'is_active' => true,
        ]);

        $startDate = now()->toDateString();
        $expectedEndDate = now()->addDays(60)->toDateString();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.users.assign-plan.store', $user), [
                'plan_id' => $plan->id,
                'shop_id' => $shop->id,
                'status' => 'active',
                'starts_at' => $startDate,
                'notes' => 'Cash paid at office',
            ])
            ->assertRedirect(route('admin.api-users.index'))
            ->assertSessionHas('status', "Plan '2 Months Growth' assigned to Tariq (Tariq General Store) until {$expectedEndDate}.");

        $this->assertDatabaseHas('subscriptions', [
            'shop_id' => $shop->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => $startDate,
            'ends_at' => $expectedEndDate,
            'notes' => 'Cash paid at office',
        ]);
    }

    public function test_admin_can_assign_plan_to_user_with_zero_shops_and_auto_creates_shop(): void
    {
        $admin = $this->createAdmin();
        $user = User::create([
            'name' => 'Kamran',
            'email' => 'kamran@example.com',
            'password' => 'password123',
        ]);

        $plan = Plan::create([
            'name' => '7-Day Free Trial',
            'slug' => 'seven-day-trial',
            'price' => 0,
            'duration_days' => 7,
            'duration_label' => '7 Days',
            'max_shops' => 1,
            'max_users' => 2,
            'max_investors' => 0,
            'allow_investor_view' => false,
            'is_active' => true,
            'is_trial' => true,
            'is_one_time' => true,
        ]);

        $expectedEndDate = now()->addDays(7)->toDateString();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.users.assign-plan.store', $user), [
                'plan_id' => $plan->id,
                'new_shop_name' => 'Kamran Electronics',
                'status' => 'trial',
            ])
            ->assertRedirect(route('admin.api-users.index'))
            ->assertSessionHas('status', "Plan '7-Day Free Trial' assigned to Kamran (Kamran Electronics) until {$expectedEndDate}.");

        $shop = Shop::where('owner_user_id', $user->id)->first();
        $this->assertNotNull($shop);
        $this->assertSame('Kamran Electronics', $shop->name);
        $this->assertTrue($shop->users()->whereKey($user->id)->wherePivot('role', 'owner')->exists());

        $this->assertDatabaseHas('subscriptions', [
            'shop_id' => $shop->id,
            'plan_id' => $plan->id,
            'status' => 'trial',
            'ends_at' => $expectedEndDate,
            'trial_ends_at' => $expectedEndDate,
        ]);
    }
}
