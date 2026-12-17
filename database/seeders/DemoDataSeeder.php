<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\GlobalCategory;
use App\Models\GlobalProduct;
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

        $shopTypes = ShopType::query()->get()->keyBy('slug');
        $globalCategoriesByType = GlobalCategory::query()->where('is_active', true)->orderBy('id')->get()->groupBy('shop_type_id');
        $globalProductsByType = GlobalProduct::query()->where('is_active', true)->orderBy('id')->get()->groupBy('shop_type_id');
        $now = now();
        $today = today();

        DB::transaction(function () use ($shopTypes, $globalCategoriesByType, $globalProductsByType, $now, $today): void {
            $admin = Admin::updateOrCreate(
                ['email' => 'demo-admin@retalors.test'],
                ['name' => 'Demo Admin', 'password' => 'password'],
            );

            // 1. Seed 4 SaaS Plans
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

            // 2. Shared Staff & Investor Demo Users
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

            // 3. Clean up stale old demo shops for demo-owner@retalors.test so they have EXACTLY 5 Paan shops
            $demoOwnerExisting = User::where('email', 'demo-owner@retalors.test')->first();
            $keepDemoSlugs = [
                'karachi-famous-paan-gulshan',
                'karachi-famous-paan-dha',
                'karachi-famous-paan-clifton',
                'karachi-famous-paan-tariq-road',
                'karachi-famous-paan-nazimabad',
            ];
            if ($demoOwnerExisting !== null) {
                Shop::query()
                    ->where('owner_user_id', $demoOwnerExisting->id)
                    ->whereNotIn('slug', $keepDemoSlugs)
                    ->delete();
            }
            Shop::where('slug', 'demo-retalors-shop')->delete();

            // 4. Define 10 Realistic Owners & their 24 Shops (strictly <= plan.max_shops)
            $ownerGroups = [
                [
                    'email' => 'demo-owner@retalors.test',
                    'name' => 'Haji Muhammad Tariq',
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(10),
                    'sub_ends' => $today->copy()->addDays(20),
                    'with_investor' => true,
                    'full_catalog' => true,
                    'extra_payments' => ['pending', 'rejected'],
                    'shops' => [
                        ['name' => 'Karachi Famous Paan — Gulshan', 'slug' => 'karachi-famous-paan-gulshan', 'type' => 'paan-tobacco-shop', 'city' => 'Karachi', 'phone' => '0300-2110001', 'base_sale' => 58000],
                        ['name' => 'Karachi Famous Paan — DHA', 'slug' => 'karachi-famous-paan-dha', 'type' => 'paan-tobacco-shop', 'city' => 'Karachi', 'phone' => '0300-2110002', 'base_sale' => 72000],
                        ['name' => 'Karachi Famous Paan — Clifton', 'slug' => 'karachi-famous-paan-clifton', 'type' => 'paan-tobacco-shop', 'city' => 'Karachi', 'phone' => '0300-2110003', 'base_sale' => 64000],
                        ['name' => 'Karachi Famous Paan — Tariq Road', 'slug' => 'karachi-famous-paan-tariq-road', 'type' => 'paan-tobacco-shop', 'city' => 'Karachi', 'phone' => '0300-2110004', 'base_sale' => 51000],
                        ['name' => 'Karachi Famous Paan — Nazimabad', 'slug' => 'karachi-famous-paan-nazimabad', 'type' => 'paan-tobacco-shop', 'city' => 'Karachi', 'phone' => '0300-2110005', 'base_sale' => 45000],
                    ],
                ],
                [
                    'email' => 'tariq-kiryana@retalors.test',
                    'name' => 'Mian Tariq Mahmood',
                    'plan' => $enterprisePlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(12),
                    'sub_ends' => $today->copy()->addDays(18),
                    'with_investor' => true,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Al-Madina Super Mart — Johar Town', 'slug' => 'al-madina-mart-johar-town', 'type' => 'general-store', 'city' => 'Lahore', 'phone' => '0301-4110001', 'base_sale' => 68000],
                        ['name' => 'Al-Madina Super Mart — DHA', 'slug' => 'al-madina-mart-dha', 'type' => 'general-store', 'city' => 'Lahore', 'phone' => '0301-4110002', 'base_sale' => 75000],
                        ['name' => 'Al-Madina Super Mart — Model Town', 'slug' => 'al-madina-mart-model-town', 'type' => 'general-store', 'city' => 'Lahore', 'phone' => '0301-4110003', 'base_sale' => 52000],
                        ['name' => 'Al-Madina Cash & Carry — Bahria', 'slug' => 'al-madina-cash-carry-bahria', 'type' => 'general-store', 'city' => 'Lahore', 'phone' => '0301-4110004', 'base_sale' => 61000],
                        ['name' => 'Al-Madina Grocery — Gulberg', 'slug' => 'al-madina-grocery-gulberg', 'type' => 'general-store', 'city' => 'Lahore', 'phone' => '0301-4110005', 'base_sale' => 48000],
                    ],
                ],
                [
                    'email' => 'dr-salman@retalors.test',
                    'name' => 'Dr. Salman Raza',
                    'plan' => $growthPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(20),
                    'sub_ends' => $today->copy()->addDays(40),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Salman Pharmacy — F-10', 'slug' => 'salman-pharmacy-f10', 'type' => 'medical-pharmacy', 'city' => 'Islamabad', 'phone' => '0333-5110001', 'base_sale' => 44000],
                        ['name' => 'Salman Pharmacy — G-11', 'slug' => 'salman-pharmacy-g11', 'type' => 'medical-pharmacy', 'city' => 'Islamabad', 'phone' => '0333-5110002', 'base_sale' => 38000],
                        ['name' => 'Salman Pharmacy — Blue Area', 'slug' => 'salman-pharmacy-blue-area', 'type' => 'medical-pharmacy', 'city' => 'Islamabad', 'phone' => '0333-5110003', 'base_sale' => 53000],
                    ],
                ],
                [
                    'email' => 'bilal-mobile@retalors.test',
                    'name' => 'Bilal Qureshi',
                    'plan' => $growthPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(52),
                    'sub_ends' => $today->copy()->addDays(8),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'extra_payments' => ['pending'],
                    'shops' => [
                        ['name' => 'Bilal Mobile Hub — Saddar', 'slug' => 'bilal-mobile-saddar', 'type' => 'mobile-accessories', 'city' => 'Rawalpindi', 'phone' => '0312-6110001', 'base_sale' => 56000],
                        ['name' => 'Bilal Mobile Hub — Commercial Market', 'slug' => 'bilal-mobile-commercial', 'type' => 'mobile-accessories', 'city' => 'Rawalpindi', 'phone' => '0312-6110002', 'base_sale' => 42000],
                        ['name' => 'Bilal Mobile Hub — Hall Road', 'slug' => 'bilal-mobile-hall-road', 'type' => 'mobile-accessories', 'city' => 'Lahore', 'phone' => '0312-6110003', 'base_sale' => 63000],
                    ],
                ],
                [
                    'email' => 'sara-garments@retalors.test',
                    'name' => 'Sara Ahmed',
                    'plan' => $growthPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(15),
                    'sub_ends' => $today->copy()->addDays(45),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Sara Fashion Point — D-Ground', 'slug' => 'sara-fashion-dground', 'type' => 'garments-clothing', 'city' => 'Faisalabad', 'phone' => '0321-7110001', 'base_sale' => 49000],
                        ['name' => 'Sara Fashion Point — Liberty', 'slug' => 'sara-fashion-liberty', 'type' => 'garments-clothing', 'city' => 'Lahore', 'phone' => '0321-7110002', 'base_sale' => 55000],
                    ],
                ],
                [
                    'email' => 'usman-paan@retalors.test',
                    'name' => 'Usman Farooq',
                    'plan' => $growthPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(18),
                    'sub_ends' => $today->copy()->addDays(42),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Usman Shahi Paan — Anarkali', 'slug' => 'usman-shahi-paan-anarkali', 'type' => 'paan-tobacco-shop', 'city' => 'Lahore', 'phone' => '0345-8110001', 'base_sale' => 34000],
                        ['name' => 'Usman Shahi Paan — Barkat Market', 'slug' => 'usman-shahi-paan-barkat', 'type' => 'paan-tobacco-shop', 'city' => 'Lahore', 'phone' => '0345-8110002', 'base_sale' => 39000],
                    ],
                ],
                [
                    'email' => 'hamza-mart@retalors.test',
                    'name' => 'Hamza Siddiqui',
                    'plan' => $starterPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(26),
                    'sub_ends' => $today->copy()->addDays(4), // expiring soon
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Hamza Kiryana & Mart', 'slug' => 'hamza-kiryana-mart', 'type' => 'general-store', 'city' => 'Multan', 'phone' => '0302-9110001', 'base_sale' => 27000],
                    ],
                ],
                [
                    'email' => 'ayesha-pharma@retalors.test',
                    'name' => 'Ayesha Khan',
                    'plan' => $starterPlan,
                    'sub_status' => 'active',
                    'sub_starts' => $today->copy()->subDays(8),
                    'sub_ends' => $today->copy()->addDays(22),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Ayesha Health Pharmacy', 'slug' => 'ayesha-health-pharmacy', 'type' => 'medical-pharmacy', 'city' => 'Peshawar', 'phone' => '0315-9220001', 'base_sale' => 31000],
                    ],
                ],
                [
                    'email' => 'kamran-mobile@retalors.test',
                    'name' => 'Kamran Ali',
                    'plan' => $trialPlan,
                    'sub_status' => 'trial',
                    'sub_starts' => $today->copy()->subDays(2),
                    'sub_ends' => $today->copy()->addDays(5),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Kamran Mobile Zone', 'slug' => 'kamran-mobile-zone', 'type' => 'mobile-accessories', 'city' => 'Gujranwala', 'phone' => '0303-9330001', 'base_sale' => 22000],
                    ],
                ],
                [
                    'email' => 'zain-fashion@retalors.test',
                    'name' => 'Zainab & Zain Garments',
                    'plan' => $starterPlan,
                    'sub_status' => 'pending',
                    'sub_starts' => $today->copy(),
                    'sub_ends' => $today->copy()->addDays(30),
                    'with_investor' => false,
                    'full_catalog' => false,
                    'shops' => [
                        ['name' => 'Zain Fashion House', 'slug' => 'zain-fashion-house', 'type' => 'garments-clothing', 'city' => 'Sialkot', 'phone' => '0322-9440001', 'base_sale' => 25000],
                    ],
                ],
            ];

            $shopIndex = 0;

            foreach ($ownerGroups as $group) {
                $owner = User::updateOrCreate(
                    ['email' => $group['email']],
                    ['name' => $group['name'], 'password' => 'password'],
                );

                $isMainOwner = $group['email'] === 'demo-owner@retalors.test';
                $plan = $group['plan'];

                foreach ($group['shops'] as $branchIdx => $spec) {
                    $shopIndex++;
                    $shopType = $shopTypes->get($spec['type']);
                    $isPaanShop = $spec['type'] === 'paan-tobacco-shop';

                    $shop = Shop::updateOrCreate(
                        ['slug' => $spec['slug']],
                        [
                            'owner_user_id' => $owner->id,
                            'shop_type_id' => $shopType?->id,
                            'name' => $spec['name'],
                            'email' => $spec['slug'].'@retalors.test',
                            'phone' => $spec['phone'],
                            'address' => 'Main Commercial Market, '.$spec['city'],
                            'city' => $spec['city'],
                            'status' => 'active',
                        ],
                    );

                    // Attach Owner + Staff (strictly <= max_users)
                    $pivotMap = [
                        $owner->id => ['role' => 'owner', 'status' => 'active'],
                    ];
                    if ($isMainOwner) {
                        $pivotMap[$demoStaff->id] = ['role' => 'staff', 'status' => 'active'];
                        $pivotMap[$demoManager->id] = ['role' => 'manager', 'status' => 'active'];
                    }
                    $shop->users()->syncWithoutDetaching($pivotMap);

                    // Seed owner's subscription on their primary branch (Branch #0)
                    if ($branchIdx === 0) {
                        $subscription = Subscription::updateOrCreate(
                            ['shop_id' => $shop->id, 'plan_id' => $plan->id],
                            [
                                'status' => $group['sub_status'],
                                'price' => $plan->price,
                                'starts_at' => $group['sub_starts']->toDateString(),
                                'ends_at' => $group['sub_ends']->toDateString(),
                                'trial_ends_at' => $group['sub_status'] === 'trial' ? $group['sub_ends']->toDateString() : null,
                                'subscribed_at' => $group['sub_starts'],
                                'notes' => 'Seeded demo subscription.',
                            ],
                        );

                        if ((float) $plan->price > 0 && ! SubscriptionPayment::where('subscription_id', $subscription->id)->exists()) {
                            $isPendingOnly = $group['sub_status'] === 'pending';

                            SubscriptionPayment::create([
                                'subscription_id' => $subscription->id,
                                'shop_id' => $shop->id,
                                'plan_id' => $plan->id,
                                'user_id' => $owner->id,
                                'reviewed_by_admin_id' => $isPendingOnly ? null : $admin->id,
                                'payment_method' => $isPendingOnly ? 'ibft' : ($shopIndex % 2 === 0 ? 'cash' : 'ibft'),
                                'status' => $isPendingOnly ? 'pending' : 'approved',
                                'amount' => $plan->price,
                                'reference_no' => 'IBFT-'.strtoupper(Str::random(8)),
                                'notes' => $isPendingOnly ? 'New starter plan IBFT slip.' : 'Subscription payment verified.',
                                'admin_note' => $isPendingOnly ? null : 'Approved by admin.',
                                'reviewed_at' => $isPendingOnly ? null : $now->copy()->subDays(min($shopIndex, 10)),
                            ]);

                            foreach ($group['extra_payments'] ?? [] as $extraStatus) {
                                SubscriptionPayment::create([
                                    'subscription_id' => $subscription->id,
                                    'shop_id' => $shop->id,
                                    'plan_id' => $plan->id,
                                    'user_id' => $owner->id,
                                    'reviewed_by_admin_id' => $extraStatus === 'rejected' ? $admin->id : null,
                                    'payment_method' => 'ibft',
                                    'status' => $extraStatus,
                                    'amount' => $plan->price,
                                    'reference_no' => 'IBFT-'.strtoupper($extraStatus).'-'.$shop->id,
                                    'notes' => $extraStatus === 'pending' ? 'Early renewal transfer slip.' : 'Unclear screenshot re-upload.',
                                    'admin_note' => $extraStatus === 'rejected' ? 'Blurry receipt; please re-upload.' : null,
                                    'reviewed_at' => $extraStatus === 'rejected' ? $now->copy()->subDays(12) : null,
                                ]);
                            }
                        }
                    }

                    // 5. Bulk Seed Products from ShopType Global Catalog (108 for demo-owner's 5 Paan shops, 30 for others)
                    if ($shopType !== null && ! Product::where('shop_id', $shop->id)->exists()) {
                        $gCats = $globalCategoriesByType->get($shopType->id, collect());
                        $localCatByGlobalId = [];
                        foreach ($gCats as $gCat) {
                            $cat = Category::firstOrCreate(
                                ['shop_id' => $shop->id, 'slug' => $gCat->slug],
                                [
                                    'global_category_id' => $gCat->id,
                                    'name' => $gCat->name,
                                    'status' => 'active',
                                ],
                            );
                            $localCatByGlobalId[$gCat->id] = $cat->id;
                        }

                        $gProds = $globalProductsByType->get($shopType->id, collect());
                        if (! $group['full_catalog']) {
                            $gProds = $gProds->take(30);
                        }

                        $prodRows = [];
                        foreach ($gProds as $pIdx => $gp) {
                            $qty = match ($pIdx) {
                                0 => 0,
                                1 => 2,
                                2 => 4,
                                3 => 5,
                                default => 12 + (($shopIndex * 5 + $pIdx * 7) % 65),
                            };

                            $prodRows[] = [
                                'shop_id' => $shop->id,
                                'category_id' => $gp->global_category_id ? ($localCatByGlobalId[$gp->global_category_id] ?? null) : null,
                                'global_product_id' => $gp->id,
                                'name' => $gp->name,
                                'slug' => $gp->slug,
                                'sku' => $gp->sku,
                                'description' => $gp->description,
                                'purchase_price' => $gp->default_purchase_price,
                                'sale_price' => $gp->default_sale_price,
                                'stock_quantity' => $qty,
                                'last_purchase_price' => $gp->default_purchase_price,
                                'last_sale_price' => $gp->default_sale_price,
                                'last_stock_quantity' => 0,
                                'status' => 'active',
                                'created_at' => $now->copy()->subDays(90),
                                'updated_at' => $now->copy()->subDays(90),
                            ];
                        }

                        foreach (array_chunk($prodRows, 100) as $chunk) {
                            Product::insert($chunk);
                        }

                        // Opening stock logs for first 12 products
                        $sampleProducts = $shop->products()->orderBy('id')->take(12)->get();
                        $logRows = [];
                        foreach ($sampleProducts as $sp) {
                            $logRows[] = [
                                'shop_id' => $shop->id,
                                'product_id' => $sp->id,
                                'user_id' => $owner->id,
                                'type' => 'create',
                                'previous_stock_quantity' => 0,
                                'new_stock_quantity' => $sp->stock_quantity,
                                'quantity_delta' => $sp->stock_quantity,
                                'previous_purchase_price' => null,
                                'new_purchase_price' => $sp->purchase_price,
                                'previous_sale_price' => null,
                                'new_sale_price' => $sp->sale_price,
                                'note' => 'Opening inventory',
                                'created_at' => $now->copy()->subDays(90),
                                'updated_at' => $now->copy()->subDays(90),
                            ];
                        }
                        if ($logRows !== []) {
                            ProductStockLog::insert($logRows);
                        }
                    }

                    // 6. 90 Days of Daily Sales (overnight 14:00 -> 02:00 next day for Paan shops!)
                    if (! Sale::where('shop_id', $shop->id)->exists()) {
                        $saleRows = [];
                        $baseSale = $spec['base_sale'];

                        for ($day = 89; $day >= 0; $day--) {
                            $d = $today->copy()->subDays($day);
                            $startDateStr = $d->toDateString();
                            $endDateStr = $isPaanShop ? $d->copy()->addDay()->toDateString() : $startDateStr;
                            $weekendBoost = $d->isWeekend() ? 1.22 : 1.0;
                            $wave = 0.85 + ((($day * 11 + $shopIndex * 7) % 32) / 100);
                            $amount = round($baseSale * $weekendBoost * $wave, 2);

                            $saleRows[] = [
                                'shop_id' => $shop->id,
                                'user_id' => ($isMainOwner && $day % 2 === 1) ? $demoStaff->id : $owner->id,
                                'sale_date' => $startDateStr,
                                'start_date' => $startDateStr,
                                'end_date' => $endDateStr,
                                'start_time' => $isPaanShop ? '14:00' : '09:00',
                                'end_time' => $isPaanShop ? '02:00' : '22:00',
                                'sales' => $amount,
                                'created_at' => $d->copy()->setTime(22, 15),
                                'updated_at' => $d->copy()->setTime(22, 15),
                            ];
                        }
                        Sale::insert($saleRows);
                    }

                    // 7. 3 Months of Expenses
                    $expenseTypeNames = ['Shop Rent', 'Electricity Bill', 'Staff Tea & Meals', 'Transport & Delivery', 'Maintenance'];
                    $expenseTypeIds = [];
                    foreach ($expenseTypeNames as $typeName) {
                        $et = ExpenseType::firstOrCreate(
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
                                'amount' => 40000 + (($shopIndex % 5) * 6000),
                                'expense_date' => $rentDate->toDateString(),
                                'description' => 'Monthly shop rent',
                                'created_at' => $rentDate,
                                'updated_at' => $rentDate,
                            ];
                            $expenseRows[] = [
                                'shop_id' => $shop->id,
                                'expense_type_id' => $expenseTypeIds['Electricity Bill'],
                                'user_id' => $owner->id,
                                'amount' => 16000 + (($shopIndex % 4) * 2000),
                                'expense_date' => $billDate->toDateString(),
                                'description' => 'Commercial electricity bill',
                                'created_at' => $billDate,
                                'updated_at' => $billDate,
                            ];
                        }

                        for ($day = 84; $day >= 0; $day -= 7) {
                            $d = $today->copy()->subDays($day);
                            $typeKey = ($day % 14 === 0) ? 'Transport & Delivery' : 'Staff Tea & Meals';
                            $expenseRows[] = [
                                'shop_id' => $shop->id,
                                'expense_type_id' => $expenseTypeIds[$typeKey],
                                'user_id' => $owner->id,
                                'amount' => $typeKey === 'Transport & Delivery' ? 2200 : 950,
                                'expense_date' => $d->toDateString(),
                                'description' => $typeKey === 'Transport & Delivery' ? 'Stock transport & loader' : 'Daily staff tea & ice',
                                'created_at' => $d,
                                'updated_at' => $d,
                            ];
                        }
                        Expense::insert($expenseRows);
                    }

                    // 8. Suppliers + 3 Months of Purchases + Supplier Khata
                    if (! Supplier::where('shop_id', $shop->id)->exists()) {
                        $supplierTemplates = $isPaanShop
                            ? [
                                ['name' => 'Jodia Bazar Paan & Supari Mart', 'company' => 'Jodia Wholesale', 'phone' => '0300-2211401'],
                                ['name' => 'Karachi Tobacco Distributors', 'company' => 'KTD Agencies', 'phone' => '0321-3322502'],
                                ['name' => 'Beverage Express Depot', 'company' => 'Cold Drinks Supply', 'phone' => '0333-4433603'],
                            ]
                            : [
                                ['name' => 'Al-Fatah Wholesale Distributors', 'company' => 'Al-Fatah Traders', 'phone' => '0300-8441101'],
                                ['name' => 'Bismillah Trading Co.', 'company' => 'Bismillah Corp', 'phone' => '0321-4552202'],
                                ['name' => 'City Cash & Supply', 'company' => 'CCS Logistics', 'phone' => '0333-9883303'],
                            ];

                        $suppliers = [];
                        foreach ($supplierTemplates as $sIdx => $tpl) {
                            $suppliers[] = Supplier::create([
                                'shop_id' => $shop->id,
                                'name' => $tpl['name'],
                                'company' => $tpl['company'],
                                'phone' => $tpl['phone'],
                                'address' => $spec['city'].' Wholesale Market',
                                'opening_balance' => $sIdx === 0 ? 12000 : 0,
                                'current_balance' => $sIdx === 0 ? 12000 : 0,
                                'status' => 'active',
                            ]);
                        }

                        $supplierTxRows = [];
                        for ($day = 84; $day >= 0; $day -= 7) {
                            $d = $today->copy()->subDays($day);
                            $supplier = $suppliers[($day / 7) % count($suppliers)];
                            $amount = round($spec['base_sale'] * 2.1, 2);
                            $mode = ($day % 21 === 0) ? 'credit' : (($day % 14 === 0) ? 'partial' : 'cash');
                            $paid = $mode === 'cash' ? $amount : ($mode === 'credit' ? 0 : round($amount * 0.65, 2));

                            $purchase = Purchase::create([
                                'shop_id' => $shop->id,
                                'supplier_id' => $supplier->id,
                                'user_id' => $owner->id,
                                'start_date' => $d->toDateString(),
                                'end_date' => $d->toDateString(),
                                'start_time' => '10:00',
                                'end_time' => '12:30',
                                'amount' => $amount,
                                'paid_amount' => $paid,
                                'payment_status' => $mode,
                                'description' => 'Weekly wholesale stock batch',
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

                        foreach ($suppliers as $supplier) {
                            if ((float) $supplier->current_balance > 18000) {
                                $pay = 12000.0;
                                $supplier->current_balance = round((float) $supplier->current_balance - $pay, 2);
                                $supplierTxRows[] = [
                                    'shop_id' => $shop->id,
                                    'supplier_id' => $supplier->id,
                                    'purchase_id' => null,
                                    'user_id' => $owner->id,
                                    'type' => 'payment',
                                    'amount' => $pay,
                                    'balance_after' => $supplier->current_balance,
                                    'transaction_date' => $today->copy()->subDays(2)->toDateString(),
                                    'note' => 'Cash payment settled',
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

                    // 9. Customers + Customer Khata (Udhaar / Wapsi)
                    if (! Customer::where('shop_id', $shop->id)->exists()) {
                        $customerTemplates = [
                            ['name' => 'Imran Butt', 'phone' => '03001122334', 'debit' => 6500, 'credit' => 2500],
                            ['name' => 'Kashif Mehmood', 'phone' => '03212233445', 'debit' => 9800, 'credit' => 4000],
                            ['name' => 'Zafar Iqbal', 'phone' => '03333344556', 'debit' => 3500, 'credit' => 3500],
                            ['name' => 'Nadeem Sheikh', 'phone' => '03124455667', 'debit' => 14200, 'credit' => 5200],
                        ];

                        $custTxRows = [];
                        foreach ($customerTemplates as $cIdx => $ct) {
                            $finalBal = round($ct['debit'] - $ct['credit'], 2);
                            $customer = Customer::create([
                                'shop_id' => $shop->id,
                                'name' => $ct['name'],
                                'phone' => $ct['phone'],
                                'address' => 'Block '.($cIdx + 2).', '.$spec['city'],
                                'opening_balance' => 0,
                                'current_balance' => $finalBal,
                                'status' => 'active',
                            ]);

                            $d1 = $today->copy()->subDays(10 - $cIdx);
                            $d2 = $today->copy()->subDays(3);

                            $custTxRows[] = [
                                'shop_id' => $shop->id,
                                'customer_id' => $customer->id,
                                'user_id' => $owner->id,
                                'type' => 'debit',
                                'amount' => $ct['debit'],
                                'balance_after' => $ct['debit'],
                                'transaction_date' => $d1->toDateString(),
                                'note' => 'Regular khata udhaar',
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

                    // 10. Investors & 14-day Investor Daily Earnings (strictly <= max_investors)
                    if ($group['with_investor'] && $branchIdx < 2 && $plan->max_investors > 0) {
                        $investor = ShopInvestor::updateOrCreate(
                            ['shop_id' => $shop->id, 'user_id' => $demoInvestorUser->id],
                            [
                                'name' => $demoInvestorUser->name,
                                'email' => $demoInvestorUser->email,
                                'payout_type' => 'percentage',
                                'payout_value' => $branchIdx === 0 ? 15 : 10,
                                'status' => 'active',
                                'notes' => 'Silent partner profit share.',
                            ],
                        );

                        if (! ShopInvestorDailyEarning::where('shop_investor_id', $investor->id)->exists()) {
                            $earningRows = [];
                            for ($day = 13; $day >= 0; $day--) {
                                $d = $today->copy()->subDays($day);
                                $salesAmt = round($spec['base_sale'] * 0.95, 2);
                                $opExp = 2400.0;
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
                                    'notes' => 'Daily partner share',
                                    'created_at' => $d,
                                    'updated_at' => $d,
                                ];
                            }
                            ShopInvestorDailyEarning::insert($earningRows);
                        }
                    }

                    // 11. Real-World Stock Audits: 5 per shop (2 completed monthly, 2 completed weekly, 1 daily draft)
                    if (! StockAudit::where('shop_id', $shop->id)->exists()) {
                        $auditProducts = $shop->products()->orderBy('id')->take(12)->get();

                        if ($auditProducts->isNotEmpty()) {
                            $auditConfigs = [
                                ['frequency' => 'monthly', 'status' => 'completed', 'days_ago' => 60, 'notes' => 'Month 1 full physical shelf audit'],
                                ['frequency' => 'monthly', 'status' => 'completed', 'days_ago' => 30, 'notes' => 'Month 2 full physical shelf audit'],
                                ['frequency' => 'weekly', 'status' => 'completed', 'days_ago' => 14, 'notes' => 'Bi-weekly fast-moving items count'],
                                ['frequency' => 'weekly', 'status' => 'completed', 'days_ago' => 7, 'notes' => 'Last week shelf verification'],
                                ['frequency' => 'daily', 'status' => 'draft', 'days_ago' => 0, 'notes' => 'Today evening draft count — waiting for owner approval'],
                            ];

                            foreach ($auditConfigs as $aIdx => $ac) {
                                $auditDate = $today->copy()->subDays($ac['days_ago']);
                                $audit = StockAudit::create([
                                    'shop_id' => $shop->id,
                                    'created_by_user_id' => $isMainOwner ? $demoStaff->id : $owner->id,
                                    'finalized_by_user_id' => $ac['status'] === 'completed' ? $owner->id : null,
                                    'frequency' => $ac['frequency'],
                                    'audit_date' => $auditDate->toDateString(),
                                    'status' => $ac['status'],
                                    'notes' => $ac['notes'],
                                    'completed_at' => $ac['status'] === 'completed' ? $auditDate->copy()->setTime(23, 0) : null,
                                ]);

                                $matched = 0;
                                $varied = 0;
                                $varValTotal = 0.0;
                                $itemRows = [];

                                foreach ($auditProducts as $pIdx => $product) {
                                    $sysQty = (int) $product->stock_quantity;
                                    // Realistic variances: mostly matched, small shortages (-1 to -3), occasional +1 surplus
                                    $delta = 0;
                                    if ($pIdx === 1) {
                                        $delta = -min(2, $sysQty);
                                    } elseif ($pIdx === 4 && $aIdx % 2 === 0) {
                                        $delta = -min(1, $sysQty);
                                    } elseif ($pIdx === 7 && $aIdx >= 2) {
                                        $delta = 1;
                                    } elseif ($pIdx === 10 && $aIdx === 4) {
                                        $delta = -min(3, $sysQty);
                                    }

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
                                        'note' => $varQty < 0 ? 'Shortage / damaged stock' : ($varQty > 0 ? 'Extra pack found on back shelf' : null),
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
                }
            }

            $this->command?->info('Demo data seeded: 5 Shop Types (540+ global products), 10 owners, 24 shops (strictly within max_shops), 90-day sales, khata, and 120 stock audits.');
        });
    }
}
