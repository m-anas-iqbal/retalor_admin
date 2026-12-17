<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\ShopType;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PlanLimitService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_skips_when_disabled(): void
    {
        config(['retalors.demo_data_seed' => false]);

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseMissing('plans', ['slug' => 'business-enterprise']);
        $this->assertDatabaseMissing('shops', ['slug' => 'karachi-famous-paan-gulshan']);
    }

    public function test_demo_data_seeder_populates_rich_dataset_with_strict_plan_limits(): void
    {
        config(['retalors.demo_data_seed' => true]);

        $this->seed(DemoDataSeeder::class);

        $this->assertTrue(Admin::where('email', 'demo-admin@retalors.test')->exists());

        // 1. 5 Shop Types, each with >= 100 global products
        $shopTypes = ShopType::withCount('globalProducts')->get();
        $this->assertSame(5, $shopTypes->count());
        $this->assertTrue($shopTypes->contains('slug', 'paan-tobacco-shop'));

        foreach ($shopTypes as $shopType) {
            $this->assertGreaterThanOrEqual(
                100,
                $shopType->global_products_count,
                "ShopType {$shopType->slug} should have >= 100 global products",
            );
        }

        // 2. demo-owner@retalors.test has EXACTLY 5 Paan & Tobacco shops, each with >= 100 products
        $paanType = ShopType::where('slug', 'paan-tobacco-shop')->firstOrFail();
        $demoOwner = User::where('email', 'demo-owner@retalors.test')->firstOrFail();
        $demoShops = $demoOwner->ownedShops()->withCount('products')->get();

        $this->assertSame(5, $demoShops->count());
        foreach ($demoShops as $shop) {
            $this->assertSame($paanType->id, $shop->shop_type_id);
            $this->assertGreaterThanOrEqual(100, $shop->products_count);
        }

        // 3. All 10 realistic owners exist and NO owner exceeds their plan's max_shops
        $ownerEmails = [
            'demo-owner@retalors.test',
            'tariq-kiryana@retalors.test',
            'dr-salman@retalors.test',
            'bilal-mobile@retalors.test',
            'sara-garments@retalors.test',
            'usman-paan@retalors.test',
            'hamza-mart@retalors.test',
            'ayesha-pharma@retalors.test',
            'kamran-mobile@retalors.test',
            'zain-fashion@retalors.test',
        ];

        $planLimitService = app(PlanLimitService::class);
        foreach ($ownerEmails as $email) {
            $owner = User::where('email', $email)->first();
            $this->assertNotNull($owner, "Owner {$email} should exist");

            $quota = $planLimitService->shopQuota($owner);
            $this->assertNotNull($quota['max_shops'], "Owner {$email} should have a plan max_shops limit");
            $this->assertLessThanOrEqual(
                $quota['max_shops'],
                $quota['used_shops'],
                "Owner {$email} exceeded max_shops ({$quota['used_shops']} > {$quota['max_shops']})",
            );
        }

        $this->assertSame(24, Shop::count());

        // 4. Rich 90-day sales (>= 2000), purchases, expenses, khata, and stock audits
        $this->assertGreaterThanOrEqual(2000, Sale::count());
        $this->assertGreaterThan(0, Purchase::count());
        $this->assertGreaterThan(0, Expense::count());
        $this->assertGreaterThan(0, Customer::count());
        $this->assertGreaterThan(0, Supplier::count());
        $this->assertGreaterThan(0, StockAudit::where('status', 'draft')->count());
        $this->assertGreaterThan(0, StockAudit::where('status', 'completed')->count());
        $this->assertGreaterThan(0, StockAuditItem::count());
        $this->assertTrue(Plan::where('slug', 'business-enterprise')->exists());
    }
}
