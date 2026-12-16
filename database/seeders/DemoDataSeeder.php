<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductStockLog;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Shop;
use App\Models\ShopInvestor;
use App\Models\ShopInvestorDailyEarning;
use App\Models\ShopType;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Models\User;
use App\Services\CatalogSyncService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! config('retalors.demo_data_seed')) {
            return;
        }

        $this->call(ShopTypeCatalogSeeder::class);

        $catalogSync = app(CatalogSyncService::class);
        $shopTypes = ShopType::query()->get()->keyBy('slug');
        $now = now();
        $today = today();

        DB::transaction(function () use ($catalogSync, $shopTypes, $now, $today): void {
            $admin = Admin::updateOrCreate(
                ['email' => 'demo-admin@retalors.test'],
                ['name' => 'Demo Admin', 'password' => 'password'],
            );

            // 1. Seed 4 realistic SaaS plans
            $trialPlan = Plan::updateOrCreate(
                ['slug' => '7-day-free-trial'],
                [
                    'name' => '7-Day Free Trial',
                    'description' => 'Try Retalors free for 7 days with full POS, Khata, and Stock tools.',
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
                ],
            );

            $starterPlan = Plan::updateOrCreate(
                ['slug' => 'starter-monthly'],
                [
                    'name' => 'Starter Monthly',
                    'description' => 'Ideal for single retail shops with up to 3 staff members.',
                    'price' => 1500,
                    'duration_days' => 30,
                    'duration_label' => '1 Month',
                    'max_shops' => 1,
                    'max_users' => 3,
                    'max_investors' => 1,
                    'allow_investor_view' => false,
                    'is_active' => true,
                    'is_trial' => false,
                    'is_one_time' => false,
                ],
            );

            $growthPlan = Plan::updateOrCreate(
                ['slug' => 'growth-2-month'],
                [
                    'name' => 'Growth 2-Month',
                    'description' => 'Multi-branch growth package with Investor Portal access.',
                    'price' => 4500,
                    'duration_days' => 60,
                    'duration_label' => '2 Months',
                    'max_shops' => 3,
                    'max_users' => 6,
                    'max_investors' => 2,
                    'allow_investor_view' => true,
                    'is_active' => true,
                    'is_trial' => false,
                    'is_one_time' => false,
                ],
            );

            $enterprisePlan = Plan::updateOrCreate(
                ['slug' => 'business-enterprise'],
                [
                    'name' => 'Business Enterprise (5 Shops)',
                    'description' => 'Full multi-shop enterprise package for retail chains up to 5 branches.',
                    'price' => 8500,
                    'duration_days' => 30,
                    'duration_label' => '1 Month',
                    'max_shops' => 5,
                    'max_users' => 15,
                    'max_investors' => 5,
                    'allow_investor_view' => true,
                    'is_active' => true,
                    'is_trial' => false,
                    'is_one_time' => false,
                ],
            );

            // 2. Main Owner + Staff + Investor accounts
            $mainOwner = User::updateOrCreate(
                ['email' => 'demo-owner@retalors.test'],
                ['name' => 'Haji Muhammad Tariq', 'password' => 'password'],
            );
            $demoStaff = User::updateOrCreate(
                ['email' => 'demo-staff@retalors.test'],
                ['name' => 'Hamza Cashier', 'password' => 'password'],
            );
            $demoManager = User::updateOrCreate(
                ['email' => 'demo-manager@retalors.test'],
                ['name' => 'Saad Manager', 'password' => 'password'],
            );
            $demoInvestorUser = User::updateOrCreate(
                ['email' => 'demo-investor@retalors.test'],
                ['name' => 'Chaudhry Aslam (Investor)', 'password' => 'password'],
            );

            // 3 Extra Shopowners
            $saraOwner = User::updateOrCreate(
                ['email' => 'sara-owner@retalors.test'],
                ['name' => 'Sara Ahmed', 'password' => 'password'],
            );
            $bilalOwner = User::updateOrCreate(
                ['email' => 'bilal-owner@retalors.test'],
                ['name' => 'Bilal Qureshi', 'password' => 'password'],
            );
            $usmanOwner = User::updateOrCreate(
                ['email' => 'usman-owner@retalors.test'],
                ['name' => 'Usman Farooq', 'password' => 'password'],
            );

            // 3. Create 5 Main Shops + 3 Extra Shops
            $shopSpecs = [
                [
                    'owner' => $mainOwner,
                    'name' => 'Al-Madina Super Mart',
                    'slug' => 'al-madina-super-mart',
                    'type' => 'general-store-kiryana',
                    'city' => 'Lahore',
                    'phone' => '0300-4112233',
                    'address' => 'Main Boulevard, Johar Town, Lahore',
                    'base_daily_sale' => 42000,
                    'with_investor' => true,
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'seed_subscription' => true,
                ],
                [
                    'owner' => $mainOwner,
                    'name' => 'Al-Madina Pharmacy Plus',
                    'slug' => 'al-madina-pharmacy-plus',
                    'type' => 'medical-pharmacy',
                    'city' => 'Lahore',
                    'phone' => '0300-4112244',
                    'address' => 'Ferozepur Road, Model Town, Lahore',
                    'base_daily_sale' => 31000,
                    'with_investor' => true,
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'seed_subscription' => false,
                ],
                [
                    'owner' => $mainOwner,
                    'name' => 'Al-Madina Mobile Hub',
                    'slug' => 'al-madina-mobile-hub',
                    'type' => 'mobile-accessories',
                    'city' => 'Rawalpindi',
                    'phone' => '0312-5544332',
                    'address' => 'Singapore Plaza, Saddar, Rawalpindi',
                    'base_daily_sale' => 54000,
                    'with_investor' => false,
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'seed_subscription' => false,
                ],
                [
                    'owner' => $mainOwner,
                    'name' => 'Al-Madina Fashion Point',
                    'slug' => 'al-madina-fashion-point',
                    'type' => 'garments',
                    'city' => 'Faisalabad',
                    'phone' => '0321-7788991',
                    'address' => 'D-Ground Commercial Area, Faisalabad',
                    'base_daily_sale' => 36500,
                    'with_investor' => false,
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'seed_subscription' => false,
                ],
                [
                    'owner' => $mainOwner,
                    'name' => 'Al-Madina Cash & Carry',
                    'slug' => 'al-madina-cash-and-carry',
                    'type' => 'general-store-kiryana',
                    'city' => 'Islamabad',
                    'phone' => '0333-9090808',
                    'address' => 'G-11 Markaz, Islamabad',
                    'base_daily_sale' => 62000,
                    'with_investor' => false,
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'seed_subscription' => false,
                ],
                // Extra 3 Shopowners
                [
                    'owner' => $saraOwner,
                    'name' => 'Sara Kiryana & General',
                    'slug' => 'sara-kiryana-general',
                    'type' => 'general-store-kiryana',
                    'city' => 'Karachi',
                    'phone' => '0345-2211998',
                    'address' => 'Gulshan-e-Iqbal Block 7, Karachi',
                    'base_daily_sale' => 24000,
                    'with_investor' => false,
                    'plan' => $starterPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(26),
                    'sub_ends' => $today->copy()->addDays(4), // expiring soon!
                    'seed_subscription' => true,
                ],
                [
                    'owner' => $bilalOwner,
                    'name' => 'Bilal Mobile & Accessories',
                    'slug' => 'bilal-mobile-accessories',
                    'type' => 'mobile-accessories',
                    'city' => 'Multan',
                    'phone' => '0301-8899776',
                    'address' => 'Hussain Agahi Road, Multan',
                    'base_daily_sale' => 29500,
                    'with_investor' => false,
                    'plan' => $growthPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(52),
                    'sub_ends' => $today->copy()->addDays(8),
                    'seed_subscription' => true,
                    'pending_renewal' => true,
                ],
                [
                    'owner' => $usmanOwner,
                    'name' => 'Usman Health Pharmacy',
                    'slug' => 'usman-health-pharmacy',
                    'type' => 'medical-pharmacy',
                    'city' => 'Peshawar',
                    'phone' => '0315-6677889',
                    'address' => 'University Road, Peshawar',
                    'base_daily_sale' => 19000,
                    'with_investor' => false,
                    'plan' => $trialPlan,
                    'sub_status' => 'trial',
                    'sub_starts' => $today->copy()->subDays(2),
                    'sub_ends' => $today->copy()->addDays(5),
                    'seed_subscription' => true,
                ],
            ];

            foreach ($shopSpecs as $idx => $spec) {
                $owner = $spec['owner'];
                $shopType = $shopTypes->get($spec['type']);

                $shop = Shop::updateOrCreate(
                    ['slug' => $spec['slug']],
                    [
                        'owner_user_id' => $owner->id,
                        'shop_type_id' => $shopType?->id,
                        'name' => $spec['name'],
                        'email' => $spec['slug'].'@retalors.test',
                        'phone' => $spec['phone'],
                        'address' => $spec['address'],
                        'city' => $spec['city'],
                        'status' => 'active',
                    ],
                );

                // Attach Owner + Staff
                $pivotMap = [
                    $owner->id => ['role' => 'owner', 'status' => 'active'],
                ];
                if ($owner->id === $mainOwner->id) {
                    $pivotMap[$demoStaff->id] = ['role' => 'staff', 'status' => 'active'];
                    if ($idx < 3) {
                        $pivotMap[$demoManager->id] = ['role' => 'manager', 'status' => 'active'];
                    }
                }
                $shop->users()->syncWithoutDetaching($pivotMap);

                // Subscription + Payments
                if ($spec['seed_subscription']) {
                    $subscription = Subscription::updateOrCreate(
                        ['shop_id' => $shop->id, 'plan_id' => $spec['plan']->id],
                        [
                            'status' => $spec['sub_status'],
                            'price' => $spec['plan']->price,
                            'starts_at' => $spec['sub_starts']->toDateString(),
                            'ends_at' => $spec['sub_ends']->toDateString(),
                            'trial_ends_at' => $spec['sub_status'] === 'trial' ? $spec['sub_ends']->toDateString() : null,
                            'subscribed_at' => $spec['sub_starts'],
                            'notes' => 'Seeded demo subscription.',
                        ],
                    );

                    if ((float) $spec['plan']->price > 0 && ! SubscriptionPayment::where('subscription_id', $subscription->id)->exists()) {
                        SubscriptionPayment::create([
                            'subscription_id' => $subscription->id,
                            'shop_id' => $shop->id,
                            'plan_id' => $spec['plan']->id,
                            'user_id' => $owner->id,
                            'reviewed_by_admin_id' => $admin->id,
                            'payment_method' => $idx % 2 === 0 ? 'ibft' : 'cash',
                            'status' => 'approved',
                            'amount' => $spec['plan']->price,
                            'reference_no' => 'IBFT-'.strtoupper(Str::random(8)),
                            'notes' => 'Initial subscription payment.',
                            'admin_note' => 'Verified & approved.',
                            'reviewed_at' => $now->copy()->subDays(min($idx + 2, 10)),
                        ]);

                        if (! empty($spec['pending_renewal'])) {
                            SubscriptionPayment::create([
                                'subscription_id' => $subscription->id,
                                'shop_id' => $shop->id,
                                'plan_id' => $spec['plan']->id,
                                'user_id' => $owner->id,
                                'payment_method' => 'ibft',
                                'status' => 'pending',
                                'amount' => $spec['plan']->price,
                                'reference_no' => 'IBFT-RENEW-2026',
                                'notes' => 'Early 2-month renewal transfer.',
                            ]);
                        }

                        if ($idx === 0) {
                            SubscriptionPayment::create([
                                'subscription_id' => $subscription->id,
                                'shop_id' => $shop->id,
                                'plan_id' => $spec['plan']->id,
                                'user_id' => $owner->id,
                                'payment_method' => 'ibft',
                                'status' => 'pending',
                                'amount' => $spec['plan']->price,
                                'reference_no' => 'IBFT-ENT-8891',
                                'notes' => 'Next month enterprise renewal slip.',
                            ]);
                            SubscriptionPayment::create([
                                'subscription_id' => $subscription->id,
                                'shop_id' => $shop->id,
                                'plan_id' => $spec['plan']->id,
                                'user_id' => $owner->id,
                                'reviewed_by_admin_id' => $admin->id,
                                'payment_method' => 'ibft',
                                'status' => 'rejected',
                                'amount' => $spec['plan']->price,
                                'reference_no' => 'IBFT-BLUR-001',
                                'notes' => 'Duplicate upload.',
                                'admin_note' => 'Screenshot was unclear; please re-upload.',
                                'reviewed_at' => $now->copy()->subDays(14),
                            ]);
                        }
                    }
                }

                // 4. Import Starter Catalog + Set Stock Quantities & Logs
                if ($shopType !== null) {
                    $catalogSync->importGlobalCatalogForShop($shop, $shopType->id);
                }

                $shopProducts = $shop->products()->orderBy('id')->get();
                if ($shopProducts->isNotEmpty() && ! ProductStockLog::where('shop_id', $shop->id)->exists()) {
                    $stockLogRows = [];
                    foreach ($shopProducts as $pIndex => $product) {
                        $qty = $pIndex === 0 ? 3 : ($pIndex === 1 ? 5 : (25 + (($idx + $pIndex) * 7) % 60));
                        $product->update([
                            'stock_quantity' => $qty,
                            'last_stock_quantity' => 0,
                            'last_purchase_price' => $product->purchase_price,
                            'last_sale_price' => $product->sale_price,
                        ]);

                        $stockLogRows[] = [
                            'shop_id' => $shop->id,
                            'product_id' => $product->id,
                            'user_id' => $owner->id,
                            'type' => 'create',
                            'previous_stock_quantity' => 0,
                            'new_stock_quantity' => $qty,
                            'quantity_delta' => $qty,
                            'previous_purchase_price' => null,
                            'new_purchase_price' => $product->purchase_price,
                            'previous_sale_price' => null,
                            'new_sale_price' => $product->sale_price,
                            'note' => 'Opening inventory',
                            'created_at' => $now->copy()->subDays(90),
                            'updated_at' => $now->copy()->subDays(90),
                        ];
                    }
                    ProductStockLog::insert($stockLogRows);
                }

                // 5. 90 Days of Daily Sales (bulk insert, idempotent)
                if (! Sale::where('shop_id', $shop->id)->exists()) {
                    $saleRows = [];
                    $baseSale = $spec['base_daily_sale'];

                    for ($day = 89; $day >= 0; $day--) {
                        $d = $today->copy()->subDays($day);
                        $dateStr = $d->toDateString();
                        $weekendBoost = $d->isWeekend() ? 1.18 : 1.0;
                        $wave = 0.85 + ((($day * 13 + $idx * 7) % 35) / 100);
                        $amount = round($baseSale * $weekendBoost * $wave, 2);

                        $saleRows[] = [
                            'shop_id' => $shop->id,
                            'user_id' => ($day % 2 === 0 || $owner->id !== $mainOwner->id) ? $owner->id : $demoStaff->id,
                            'sale_date' => $dateStr,
                            'start_date' => $dateStr,
                            'end_date' => $dateStr,
                            'start_time' => '09:00',
                            'end_time' => '21:30',
                            'sales' => $amount,
                            'created_at' => $d->copy()->setTime(21, 35),
                            'updated_at' => $d->copy()->setTime(21, 35),
                        ];
                    }
                    Sale::insert($saleRows);
                }

                // 6. 3 Months of Expense Types & Expenses (bulk insert, idempotent)
                $expenseTypeNames = ['Shop Rent', 'Electricity Bill', 'Staff Tea & Meals', 'Transport & Delivery', 'Maintenance'];
                $expenseTypeIds = [];
                foreach ($expenseTypeNames as $typeName) {
                    $et = ExpenseType::updateOrCreate(
                        ['shop_id' => $shop->id, 'slug' => Str::slug($typeName)],
                        ['name' => $typeName, 'status' => 'active'],
                    );
                    $expenseTypeIds[$typeName] = $et->id;
                }

                if (! Expense::where('shop_id', $shop->id)->exists()) {
                    $expenseRows = [];
                    for ($m = 0; $m < 3; $m++) {
                        $rentDate = $today->copy()->subMonths($m)->startOfMonth()->addDays(2);
                        $billDate = $today->copy()->subMonths($m)->startOfMonth()->addDays(10);

                        $expenseRows[] = [
                            'shop_id' => $shop->id,
                            'expense_type_id' => $expenseTypeIds['Shop Rent'],
                            'user_id' => $owner->id,
                            'amount' => 45000 + ($idx * 5000),
                            'expense_date' => $rentDate->toDateString(),
                            'description' => 'Monthly shop rent',
                            'created_at' => $rentDate,
                            'updated_at' => $rentDate,
                        ];
                        $expenseRows[] = [
                            'shop_id' => $shop->id,
                            'expense_type_id' => $expenseTypeIds['Electricity Bill'],
                            'user_id' => $owner->id,
                            'amount' => 18500 + ($idx * 1500) + ($m * 800),
                            'expense_date' => $billDate->toDateString(),
                            'description' => 'WAPDA commercial electricity bill',
                            'created_at' => $billDate,
                            'updated_at' => $billDate,
                        ];
                    }

                    // Bi-weekly operational expenses over 90 days
                    for ($day = 85; $day >= 0; $day -= 5) {
                        $d = $today->copy()->subDays($day);
                        $typeKey = ($day % 10 === 0) ? 'Transport & Delivery' : 'Staff Tea & Meals';
                        $expenseRows[] = [
                            'shop_id' => $shop->id,
                            'expense_type_id' => $expenseTypeIds[$typeKey],
                            'user_id' => $owner->id,
                            'amount' => $typeKey === 'Transport & Delivery' ? 2400 : 850,
                            'expense_date' => $d->toDateString(),
                            'description' => $typeKey === 'Transport & Delivery' ? 'Loader rickshaw & stock freight' : 'Daily staff tea & snacks',
                            'created_at' => $d,
                            'updated_at' => $d,
                        ];
                    }
                    Expense::insert($expenseRows);
                }

                // 7. Suppliers + 3 Months of Purchases + Supplier Khata Transactions
                if (! Supplier::where('shop_id', $shop->id)->exists()) {
                    $supplierTemplates = [
                        ['name' => 'Al-Fatah Wholesale Distributors', 'company' => 'Al-Fatah Traders', 'phone' => '0300-8441101'],
                        ['name' => 'Bismillah Trading Co.', 'company' => 'Bismillah Corp', 'phone' => '0321-4552202'],
                        ['name' => 'Lahore Cash & Supply', 'company' => 'LCS Logistics', 'phone' => '0333-9883303'],
                    ];

                    $suppliers = [];
                    foreach ($supplierTemplates as $sIdx => $tpl) {
                        $suppliers[] = Supplier::create([
                            'shop_id' => $shop->id,
                            'name' => $tpl['name'],
                            'company' => $tpl['company'],
                            'phone' => $tpl['phone'],
                            'address' => $spec['city'].' Wholesale Market',
                            'opening_balance' => $sIdx === 0 ? 15000 : 0,
                            'current_balance' => $sIdx === 0 ? 15000 : 0,
                            'status' => 'active',
                        ]);
                    }

                    $supplierTxRows = [];
                    for ($day = 84; $day >= 0; $day -= 7) {
                        $d = $today->copy()->subDays($day);
                        $supplier = $suppliers[($day / 7) % count($suppliers)];
                        $amount = round($spec['base_daily_sale'] * 2.4, 2);
                        $mode = ($day % 21 === 0) ? 'credit' : (($day % 14 === 0) ? 'partial' : 'cash');
                        $paid = $mode === 'cash' ? $amount : ($mode === 'credit' ? 0 : round($amount * 0.6, 2));

                        $purchase = Purchase::create([
                            'shop_id' => $shop->id,
                            'supplier_id' => $supplier->id,
                            'user_id' => $owner->id,
                            'start_date' => $d->toDateString(),
                            'end_date' => $d->toDateString(),
                            'start_time' => '10:00',
                            'end_time' => '13:00',
                            'amount' => $amount,
                            'paid_amount' => $paid,
                            'payment_status' => $mode,
                            'description' => 'Weekly stock replenishment batch',
                        ]);

                        $due = round($amount - $paid, 2);
                        if ($due > 0) {
                            $supplier->current_balance = round((float) $supplier->current_balance + $due, 2);
                            $supplierTxRows[] = [
                                'shop_id' => $shop->id,
                                'supplier_id' => $supplier->id,
                                'purchase_id' => $purchase->id,
                                'user_id' => $owner->id,
                                'type' => 'purchase',
                                'amount' => $due,
                                'balance_after' => $supplier->current_balance,
                                'transaction_date' => $d->toDateString(),
                                'note' => 'Credit balance from purchase #'.$purchase->id,
                                'created_at' => $d,
                                'updated_at' => $d,
                            ];
                        }
                    }

                    // Record a supplier payment for each supplier with balance > 20000
                    foreach ($suppliers as $supplier) {
                        if ((float) $supplier->current_balance > 20000) {
                            $payAmount = 15000.0;
                            $supplier->current_balance = round((float) $supplier->current_balance - $payAmount, 2);
                            $supplierTxRows[] = [
                                'shop_id' => $shop->id,
                                'supplier_id' => $supplier->id,
                                'purchase_id' => null,
                                'user_id' => $owner->id,
                                'type' => 'payment',
                                'amount' => $payAmount,
                                'balance_after' => $supplier->current_balance,
                                'transaction_date' => $today->copy()->subDays(2)->toDateString(),
                                'note' => 'Cash payment settled with supplier',
                                'created_at' => $now->copy()->subDays(2),
                                'updated_at' => $now->copy()->subDays(2),
                            ];
                        }
                        $supplier->save();
                    }

                    if ($supplierTxRows !== []) {
                        SupplierTransaction::insert($supplierTxRows);
                    }
                }

                // 8. Customers + Customer Khata (Udhaar / Wapsi)
                if (! Customer::where('shop_id', $shop->id)->exists()) {
                    $customerTemplates = [
                        ['name' => 'Imran Butt', 'phone' => '03001122334', 'debit' => 8500, 'credit' => 3000],
                        ['name' => 'Kashif Mehmood', 'phone' => '03212233445', 'debit' => 12000, 'credit' => 4500],
                        ['name' => 'Zafar Iqbal', 'phone' => '03333344556', 'debit' => 4200, 'credit' => 4200],
                        ['name' => 'Nadeem Sheikh', 'phone' => '03124455667', 'debit' => 16500, 'credit' => 6000],
                        ['name' => 'Rashid Malik', 'phone' => '03455566778', 'debit' => 6800, 'credit' => 2000],
                    ];

                    $custTxRows = [];
                    foreach ($customerTemplates as $cIdx => $ct) {
                        $finalBal = round($ct['debit'] - $ct['credit'], 2);
                        $customer = Customer::create([
                            'shop_id' => $shop->id,
                            'name' => $ct['name'],
                            'phone' => $ct['phone'],
                            'address' => 'Street '.($cIdx + 4).', '.$spec['city'],
                            'opening_balance' => 0,
                            'current_balance' => $finalBal,
                            'status' => 'active',
                        ]);

                        $d1 = $today->copy()->subDays(12 - $cIdx);
                        $d2 = $today->copy()->subDays(4 - min($cIdx, 3));

                        $custTxRows[] = [
                            'shop_id' => $shop->id,
                            'customer_id' => $customer->id,
                            'user_id' => $owner->id,
                            'type' => 'debit',
                            'amount' => $ct['debit'],
                            'balance_after' => $ct['debit'],
                            'transaction_date' => $d1->toDateString(),
                            'note' => 'Monthly udhaar bill',
                            'created_at' => $d1,
                            'updated_at' => $d1,
                        ];
                        $custTxRows[] = [
                            'shop_id' => $shop->id,
                            'customer_id' => $customer->id,
                            'user_id' => $owner->id,
                            'type' => 'credit',
                            'amount' => $ct['credit'],
                            'balance_after' => $finalBal,
                            'transaction_date' => $d2->toDateString(),
                            'note' => 'Cash wapsi received',
                            'created_at' => $d2,
                            'updated_at' => $d2,
                        ];
                    }
                    CustomerTransaction::insert($custTxRows);
                }

                // 9. Investors & Last 14 Days of Investor Daily Earnings (for 2 main shops)
                if ($spec['with_investor']) {
                    $investor = ShopInvestor::updateOrCreate(
                        ['shop_id' => $shop->id, 'user_id' => $demoInvestorUser->id],
                        [
                            'name' => $demoInvestorUser->name,
                            'email' => $demoInvestorUser->email,
                            'payout_type' => 'percentage',
                            'payout_value' => $idx === 0 ? 15 : 10,
                            'status' => 'active',
                            'notes' => 'Silent partner profit share.',
                        ],
                    );

                    if (! ShopInvestorDailyEarning::where('shop_investor_id', $investor->id)->exists()) {
                        $earningRows = [];
                        for ($day = 13; $day >= 0; $day--) {
                            $d = $today->copy()->subDays($day);
                            $salesAmt = round($spec['base_daily_sale'] * 0.95, 2);
                            $opExp = 2500.0;
                            $profitBefore = round($salesAmt - $opExp, 2);
                            $payoutAmt = round($profitBefore * ((float) $investor->payout_value / 100), 2);

                            $earningRows[] = [
                                'shop_id' => $shop->id,
                                'shop_investor_id' => $investor->id,
                                'generated_by_user_id' => $owner->id,
                                'report_date' => $d->toDateString(),
                                'total_sales' => $salesAmt,
                                'operating_expenses' => $opExp,
                                'investor_expenses' => $payoutAmt,
                                'profit_before_investor_payout' => $profitBefore,
                                'total_expenses' => round($opExp + $payoutAmt, 2),
                                'net_profit' => round($profitBefore - $payoutAmt, 2),
                                'payout_type' => $investor->payout_type,
                                'payout_value' => $investor->payout_value,
                                'payout_amount' => $payoutAmt,
                                'status' => 'generated',
                                'notes' => 'Auto-seeded daily partner share',
                                'created_at' => $d,
                                'updated_at' => $d,
                            ];
                        }
                        ShopInvestorDailyEarning::insert($earningRows);
                    }
                }

                // 10. Stock Audits (completed monthly & weekly + 1 daily draft)
                if ($shopProducts->isNotEmpty() && ! StockAudit::where('shop_id', $shop->id)->exists()) {
                    $auditConfigs = [
                        ['frequency' => 'monthly', 'status' => 'completed', 'days_ago' => 20, 'notes' => 'End-of-month full shelf verification'],
                        ['frequency' => 'weekly', 'status' => 'completed', 'days_ago' => 5, 'notes' => 'Weekly fast-moving items count'],
                        ['frequency' => 'daily', 'status' => 'draft', 'days_ago' => 0, 'notes' => 'Today evening draft count by staff'],
                    ];

                    foreach ($auditConfigs as $aIdx => $ac) {
                        $auditDate = $today->copy()->subDays($ac['days_ago']);
                        $audit = StockAudit::create([
                            'shop_id' => $shop->id,
                            'created_by_user_id' => $owner->id === $mainOwner->id ? $demoStaff->id : $owner->id,
                            'finalized_by_user_id' => $ac['status'] === 'completed' ? $owner->id : null,
                            'frequency' => $ac['frequency'],
                            'audit_date' => $auditDate->toDateString(),
                            'status' => $ac['status'],
                            'notes' => $ac['notes'],
                            'completed_at' => $ac['status'] === 'completed' ? $auditDate->copy()->setTime(22, 0) : null,
                        ]);

                        $matched = 0;
                        $varied = 0;
                        $varValTotal = 0.0;
                        $itemRows = [];

                        foreach ($shopProducts as $pIdx => $product) {
                            $sysQty = (int) $product->stock_quantity;
                            $delta = ($pIdx === 0 && $aIdx > 0) ? -1 : 0;
                            $counted = max($sysQty + $delta, 0);
                            $varQty = $counted - $sysQty;
                            $varVal = round($varQty * (float) $product->purchase_price, 2);

                            if ($varQty === 0) {
                                $matched++;
                            } else {
                                $varied++;
                                $varValTotal += $varVal;
                            }

                            $itemRows[] = [
                                'stock_audit_id' => $audit->id,
                                'product_id' => $product->id,
                                'system_quantity' => $sysQty,
                                'counted_quantity' => $counted,
                                'variance_quantity' => $varQty,
                                'unit_cost' => $product->purchase_price,
                                'variance_value' => $varVal,
                                'note' => $varQty < 0 ? 'Damaged/missing unit' : null,
                                'created_at' => $auditDate,
                                'updated_at' => $auditDate,
                            ];
                        }

                        StockAuditItem::insert($itemRows);
                        $audit->update([
                            'total_items' => count($itemRows),
                            'matched_items' => $matched,
                            'variance_items' => $varied,
                            'variance_value' => round($varValTotal, 2),
                        ]);
                    }
                }
            }

            $this->command?->info('Rich 3-month multi-shop demo data seeded successfully (5 shops for demo-owner@retalors.test + 3 extra shopowners).');
        });
    }
}
