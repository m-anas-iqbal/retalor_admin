<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShopDetailTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Super Admin',
            'email' => 'shop-admin@example.com',
            'password' => 'password123',
        ]);
    }

    public function test_admin_can_browse_shops_directory_and_search(): void
    {
        $admin = $this->createAdmin();
        $owner = User::create([
            'name' => 'Faisal Owner',
            'email' => 'faisal@example.com',
            'password' => 'password123',
        ]);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Faisal Super Mart',
            'slug' => 'faisal-super-mart',
            'city' => 'Lahore',
            'status' => 'active',
        ]);
        $shop->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shops.index'))
            ->assertOk()
            ->assertSee('Faisal Super Mart');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.shops.index', ['search' => 'Lahore']))
            ->assertOk()
            ->assertSee('Faisal Super Mart');
    }

    public function test_admin_can_view_all_seven_shop_detail_tabs_and_toggle_status(): void
    {
        $admin = $this->createAdmin();
        $owner = User::create([
            'name' => 'Nadia Owner',
            'email' => 'nadia@example.com',
            'password' => 'password123',
        ]);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Nadia Boutique',
            'slug' => 'nadia-boutique',
            'status' => 'active',
        ]);
        $shop->users()->attach($owner->id, ['role' => 'owner', 'status' => 'active']);

        $plan = Plan::create([
            'name' => 'Growth',
            'slug' => 'growth',
            'price' => 3000,
            'duration_days' => 30,
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
        ]);

        $shop->subscriptions()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'price' => 3000,
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(30)->toDateString(),
        ]);

        foreach (['overview', 'catalog', 'finance', 'khata', 'team', 'audits', 'billing'] as $tab) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.shops.show', ['shop' => $shop->id, 'tab' => $tab]))
                ->assertOk()
                ->assertSee('Nadia Boutique');
        }

        // Toggle active -> suspended -> active
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.shops.toggle-status', $shop))
            ->assertRedirect();

        $this->assertSame('suspended', $shop->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.shops.toggle-status', $shop))
            ->assertRedirect();

        $this->assertSame('active', $shop->fresh()->status);
    }
}
