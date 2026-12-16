<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAuditApiTest extends TestCase
{
    use RefreshDatabase;

    private function registerOwnerAndShop(string $email, string $shopName): array
    {
        $plan = Plan::firstOrCreate(
            ['slug' => 'wave3-trial'],
            [
                'name' => 'Wave 3 Trial',
                'price' => 0,
                'duration_days' => 30,
                'max_shops' => 2,
                'max_users' => 5,
                'max_investors' => 2,
                'allow_investor_view' => true,
                'is_active' => true,
                'is_trial' => true,
            ],
        );

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.random_int(1, 250).'.'.random_int(1, 250)])
            ->postJson('/api/shops/register', [
            'shop' => ['name' => $shopName],
            'owner' => [
                'name' => 'Owner '.$shopName,
                'email' => $email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
            'plan_id' => $plan->id,
        ])->assertCreated();

        return [
            'token' => $response->json('data.access_token'),
            'shop_id' => $response->json('data.shop.id'),
        ];
    }

    public function test_staff_can_create_draft_audit_cannot_finalize_and_owner_finalizes_updating_stock_and_logs(): void
    {
        ['token' => $ownerToken, 'shop_id' => $shopId] = $this->registerOwnerAndShop('audit-owner@example.com', 'Audit Mart');

        // Add staff member
        $this->withToken($ownerToken)
            ->postJson("/api/shops/{$shopId}/employees", [
                'name' => 'Cashier Staff',
                'email' => 'audit-staff@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'staff',
            ])
            ->assertCreated();

        $staffToken = $this->postJson('/api/login', [
            'email' => 'audit-staff@example.com',
            'password' => 'password123',
        ])->assertOk()->json('data.access_token');

        // Create 2 products
        $prodA = Product::create([
            'shop_id' => $shopId,
            'name' => 'Sugar 1kg',
            'slug' => 'sugar-1kg',
            'purchase_price' => 150,
            'sale_price' => 180,
            'stock_quantity' => 20,
            'status' => 'active',
        ]);

        $prodB = Product::create([
            'shop_id' => $shopId,
            'name' => 'Salt 800g',
            'slug' => 'salt-800g',
            'purchase_price' => 50,
            'sale_price' => 70,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        // Staff creates daily draft audit: Sugar missing 2 (-300), Salt matched (0)
        $draftRes = $this->withToken($staffToken)
            ->postJson("/api/shops/{$shopId}/stock-audits", [
                'frequency' => 'daily',
                'notes' => 'Evening shelf count',
                'items' => [
                    ['product_id' => $prodA->id, 'counted_quantity' => 18, 'note' => '2 torn packs'],
                    ['product_id' => $prodB->id, 'counted_quantity' => 10],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.audit.status', 'draft')
            ->assertJsonPath('data.audit.total_items', 2)
            ->assertJsonPath('data.audit.matched_items', 1)
            ->assertJsonPath('data.audit.variance_items', 1)
            ->assertJsonPath('data.audit.variance_value', '-300.00');

        $auditId = $draftRes->json('data.audit.id');

        // Staff attempts to finalize -> 403 Forbidden & stock unchanged
        $this->withToken($staffToken)
            ->postJson("/api/shops/{$shopId}/stock-audits/{$auditId}/finalize")
            ->assertStatus(403);

        $this->assertSame(20, $prodA->fresh()->stock_quantity);

        // Owner finalizes -> 200 OK, stock updated to 18, product_stock_logs has type = 'audit'
        $this->withToken($ownerToken)
            ->postJson("/api/shops/{$shopId}/stock-audits/{$auditId}/finalize")
            ->assertOk()
            ->assertJsonPath('data.audit.status', 'completed')
            ->assertJsonPath('data.audit.variance_value', '-300.00');

        $this->assertSame(18, $prodA->fresh()->stock_quantity);
        $this->assertSame(10, $prodB->fresh()->stock_quantity);

        $this->assertDatabaseHas('product_stock_logs', [
            'shop_id' => $shopId,
            'product_id' => $prodA->id,
            'type' => 'audit',
            'previous_stock_quantity' => 20,
            'new_stock_quantity' => 18,
            'quantity_delta' => -2,
        ]);

        // Cannot edit or re-finalize completed audit (422)
        $this->withToken($ownerToken)
            ->patchJson("/api/shops/{$shopId}/stock-audits/{$auditId}", ['notes' => 'Try edit'])
            ->assertStatus(422);

        $this->withToken($ownerToken)
            ->postJson("/api/shops/{$shopId}/stock-audits/{$auditId}/finalize")
            ->assertStatus(422);

        // Cross-shop isolation
        ['token' => $otherToken, 'shop_id' => $otherShopId] = $this->registerOwnerAndShop('other-audit@example.com', 'Other Shop');

        $this->withToken($otherToken)
            ->getJson("/api/shops/{$shopId}/stock-audits")
            ->assertStatus(403);

        $this->withToken($otherToken)
            ->getJson("/api/shops/{$otherShopId}/stock-audits/{$auditId}")
            ->assertStatus(404);
    }
}
