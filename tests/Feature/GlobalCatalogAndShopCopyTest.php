<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\GlobalCategory;
use App\Models\GlobalProduct;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopType;
use App\Models\User;
use Database\Seeders\ShopTypeCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalCatalogAndShopCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_shop_types_endpoint_returns_active_types_with_counts(): void
    {
        $this->seed(ShopTypeCatalogSeeder::class);

        $this->getJson('/api/shop-types')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'data.shop_types')
            ->assertJsonPath('data.shop_types.0.global_categories_count', 6);
    }

    public function test_shop_creation_auto_imports_starter_catalog_and_skips_duplicates_on_reimport(): void
    {
        $this->seed(ShopTypeCatalogSeeder::class);
        $kiryana = ShopType::where('slug', 'general-store')->firstOrFail();
        $expectedCategories = $kiryana->globalCategories()->where('is_active', true)->count();
        $expectedProducts = $kiryana->globalProducts()->where('is_active', true)->count();

        $plan = Plan::create([
            'name' => 'Business 2-Shop',
            'slug' => 'business-2-shop',
            'price' => 0,
            'duration_days' => 30,
            'max_shops' => 2,
            'max_users' => 5,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
            'is_trial' => true,
        ]);

        $register = $this->postJson('/api/shops/register', [
            'shop' => [
                'name' => 'Hafiz Kiryana',
                'shop_type_id' => $kiryana->id,
            ],
            'owner' => [
                'name' => 'Hafiz',
                'email' => 'hafiz@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $plan->id,
        ])->assertCreated();

        $register->assertJsonPath('data.catalog_import.categories_created', $expectedCategories)
            ->assertJsonPath('data.catalog_import.products_created', $expectedProducts)
            ->assertJsonPath('data.catalog_import.products_skipped', 0);

        $token = $register->json('data.access_token');
        $shopId = $register->json('data.shop.id');

        $this->assertSame($expectedProducts, Product::where('shop_id', $shopId)->count());
        $this->assertSame(0, (int) Product::where('shop_id', $shopId)->first()->stock_quantity);

        // Re-importing should skip all existing products
        $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/catalog/import-global")
            ->assertOk()
            ->assertJsonPath('data.summary.categories_created', 0)
            ->assertJsonPath('data.summary.products_created', 0)
            ->assertJsonPath('data.summary.products_skipped', $expectedProducts);
    }

    public function test_admin_can_push_global_catalog_to_shop(): void
    {
        $this->seed(ShopTypeCatalogSeeder::class);
        $pharmacy = ShopType::where('slug', 'medical-pharmacy')->firstOrFail();

        $admin = Admin::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $owner = User::create([
            'name' => 'Dr. Salman',
            'email' => 'salman@example.com',
            'password' => 'password123',
        ]);

        $shop = Shop::create([
            'owner_user_id' => $owner->id,
            'name' => 'Salman Pharmacy',
            'slug' => 'salman-pharmacy',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.global-catalog.push-to-shop'), [
                'shop_id' => $shop->id,
                'shop_type_id' => $pharmacy->id,
            ])
            ->assertRedirect();

        $this->assertSame(6, Category::where('shop_id', $shop->id)->count());
        $this->assertGreaterThanOrEqual(100, Product::where('shop_id', $shop->id)->count());
    }

    public function test_shop_to_shop_copy_supports_zero_stock_and_include_stock_and_blocks_cross_owner(): void
    {
        $plan = Plan::create([
            'name' => 'Multi Shop',
            'slug' => 'multi-shop',
            'price' => 0,
            'duration_days' => 30,
            'max_shops' => 3,
            'max_users' => 5,
            'max_investors' => 2,
            'allow_investor_view' => true,
            'is_active' => true,
            'is_trial' => true,
        ]);

        $register = $this->postJson('/api/shops/register', [
            'shop' => ['name' => 'Branch 1'],
            'owner' => [
                'name' => 'Zain',
                'email' => 'zain@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $plan->id,
        ])->assertCreated();

        $token = $register->json('data.access_token');
        $shop1Id = $register->json('data.shop.id');

        $cat = Category::create([
            'shop_id' => $shop1Id,
            'name' => 'Snacks',
            'slug' => 'snacks',
            'status' => 'active',
        ]);

        Product::create([
            'shop_id' => $shop1Id,
            'category_id' => $cat->id,
            'name' => 'Lays Classic',
            'slug' => 'lays-classic',
            'sku' => 'LAYS-01',
            'purchase_price' => 40,
            'sale_price' => 60,
            'stock_quantity' => 50,
            'status' => 'active',
        ]);

        $shop2Id = $this->withToken($token)
            ->postJson('/api/shops', ['name' => 'Branch 2'])
            ->assertCreated()
            ->json('data.shop.id');

        // Default copy -> stock = 0
        $this->withToken($token)
            ->postJson("/api/shops/{$shop2Id}/catalog/copy-from/{$shop1Id}")
            ->assertOk()
            ->assertJsonPath('data.summary.categories_created', 1)
            ->assertJsonPath('data.summary.products_created', 1);

        $copied2 = Product::where('shop_id', $shop2Id)->firstOrFail();
        $this->assertSame(0, $copied2->stock_quantity);

        // Copy with include_stock = true -> stock = 50
        $shop3Id = $this->withToken($token)
            ->postJson('/api/shops', ['name' => 'Branch 3'])
            ->assertCreated()
            ->json('data.shop.id');

        $this->withToken($token)
            ->postJson("/api/shops/{$shop3Id}/catalog/copy-from/{$shop1Id}", ['include_stock' => true])
            ->assertOk()
            ->assertJsonPath('data.summary.products_created', 1);

        $copied3 = Product::where('shop_id', $shop3Id)->firstOrFail();
        $this->assertSame(50, $copied3->stock_quantity);

        // Cross-owner copy -> 403
        $otherOwner = User::create([
            'name' => 'Other Owner',
            'email' => 'other@example.com',
            'password' => 'password123',
        ]);
        $otherShop = Shop::create([
            'owner_user_id' => $otherOwner->id,
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'status' => 'active',
        ]);

        $this->withToken($token)
            ->postJson("/api/shops/{$shop2Id}/catalog/copy-from/{$otherShop->id}")
            ->assertStatus(403);
    }
}
