<?php

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PurchasesAndKhataTest extends TestCase
{
    use RefreshDatabase;

    private function registerShopOwner(string $email, string $shopName): array
    {
        $plan = Plan::firstOrCreate(
            ['slug' => 'wave2-trial'],
            [
                'name' => 'Wave 2 Trial',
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

        $response = $this->postJson('/api/shops/register', [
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

    public function test_overnight_and_multi_day_sales_work_while_same_day_invalid_time_is_rejected(): void
    {
        ['token' => $token, 'shop_id' => $shopId] = $this->registerShopOwner('sales@example.com', 'Night Mart');

        // Overnight shift: 22:00 on day 1 -> 02:00 on day 2
        $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/sales", [
                'start_date' => '2026-06-27',
                'end_date' => '2026-06-28',
                'start_time' => '22:00',
                'end_time' => '02:00',
                'sales' => 15400,
            ])
            ->assertCreated()
            ->assertJsonPath('data.sale.start_time', '22:00')
            ->assertJsonPath('data.sale.end_time', '02:00');

        // Same-day with end_time <= start_time still fails 422
        $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/sales", [
                'start_date' => '2026-06-27',
                'end_date' => '2026-06-27',
                'start_time' => '22:00',
                'end_time' => '02:00',
                'sales' => 5000,
            ])
            ->assertStatus(422);
    }

    public function test_purchase_with_private_slip_and_credit_updates_supplier_khata(): void
    {
        Storage::fake('local');
        ['token' => $token, 'shop_id' => $shopId] = $this->registerShopOwner('buyer@example.com', 'Buyer Store');

        $supplierId = $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/suppliers", [
                'name' => 'Al-Fatah Wholesale',
                'company' => 'Al-Fatah Traders',
                'phone' => '03001234567',
                'opening_balance' => 1000,
            ])
            ->assertCreated()
            ->json('data.supplier.id');

        $slip = UploadedFile::fake()->create('bill.jpg', 120, 'image/jpeg');

        $purchaseRes = $this->withToken($token)
            ->post("/api/shops/{$shopId}/purchases", [
                'amount' => 5000,
                'supplier_id' => $supplierId,
                'payment_status' => 'partial',
                'paid_amount' => 2000,
                'description' => 'Flour & Sugar stock',
                'slip_image' => $slip,
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $purchaseId = $purchaseRes->json('data.purchase.id');
        $slipPath = $purchaseRes->json('data.purchase.slip_path');

        $this->assertNotNull($slipPath);
        Storage::disk('local')->assertExists($slipPath);
        $this->assertStringContainsString("/purchases/{$purchaseId}/slip", $purchaseRes->json('data.purchase.slip_url'));

        // Authenticated slip download succeeds
        $this->withToken($token)
            ->get("/api/shops/{$shopId}/purchases/{$purchaseId}/slip")
            ->assertOk();

        // Supplier balance should now be 1000 + (5000 - 2000) = 4000
        $this->withToken($token)
            ->getJson("/api/shops/{$shopId}/suppliers")
            ->assertOk()
            ->assertJsonPath('data.summary.total_payable', 4000)
            ->assertJsonPath('data.suppliers.0.current_balance', '4000.00');

        // Record supplier payment of 1500 -> balance becomes 2500
        $this->withToken($token)
            ->postJson("/api/shops/{$shopId}/suppliers/{$supplierId}/transactions", [
                'type' => 'payment',
                'amount' => 1500,
                'note' => 'Cash paid to driver',
            ])
            ->assertCreated()
            ->assertJsonPath('data.supplier.current_balance', '2500.00')
            ->assertJsonPath('data.transaction.balance_after', '2500.00');
    }

    public function test_customer_udhaar_ledger_and_cross_shop_isolation(): void
    {
        ['token' => $tokenA, 'shop_id' => $shopA] = $this->registerShopOwner('shopa@example.com', 'Shop A');
        ['token' => $tokenB, 'shop_id' => $shopB] = $this->registerShopOwner('shopb@example.com', 'Shop B');

        $customerId = $this->withToken($tokenA)
            ->postJson("/api/shops/{$shopA}/customers", [
                'name' => 'Imran Customer',
                'phone' => '03219876543',
                'opening_balance' => 500,
            ])
            ->assertCreated()
            ->json('data.customer.id');

        // Debit (udhaar given) +1200 -> 1700
        $this->withToken($tokenA)
            ->postJson("/api/shops/{$shopA}/customers/{$customerId}/transactions", [
                'type' => 'debit',
                'amount' => 1200,
                'note' => 'Monthly grocery',
            ])
            ->assertCreated()
            ->assertJsonPath('data.customer.current_balance', '1700.00');

        // Credit (wapsi received) -700 -> 1000
        $this->withToken($tokenA)
            ->postJson("/api/shops/{$shopA}/customers/{$customerId}/transactions", [
                'type' => 'credit',
                'amount' => 700,
                'note' => 'Partial cash return',
            ])
            ->assertCreated()
            ->assertJsonPath('data.customer.current_balance', '1000.00');

        $this->withToken($tokenA)
            ->getJson("/api/shops/{$shopA}/customers")
            ->assertOk()
            ->assertJsonPath('data.summary.total_customers', 1)
            ->assertJsonPath('data.summary.total_receivable', 1000);

        // Cross-shop isolation: Shop B cannot view or transact on Shop A's customer
        $this->withToken($tokenB)
            ->getJson("/api/shops/{$shopA}/customers")
            ->assertStatus(403);

        $this->withToken($tokenB)
            ->getJson("/api/shops/{$shopB}/customers/{$customerId}/transactions")
            ->assertStatus(404);
    }
}
