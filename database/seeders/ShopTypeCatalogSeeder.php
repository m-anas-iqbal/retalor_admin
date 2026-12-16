<?php

namespace Database\Seeders;

use App\Models\GlobalCategory;
use App\Models\GlobalProduct;
use App\Models\ShopType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ShopTypeCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [
                'name' => 'General Store / Kiryana',
                'slug' => 'general-store-kiryana',
                'description' => 'Everyday grocery, staples, tea, dairy, and household items.',
                'categories' => ['Staples & Grains', 'Beverages & Dairy', 'Household'],
                'products' => [
                    ['category' => 'Staples & Grains', 'name' => 'Chakki Atta 10kg', 'sku' => 'KIR-ATTA-10K', 'unit' => 'bag', 'purchase' => 1150, 'sale' => 1300],
                    ['category' => 'Staples & Grains', 'name' => 'Cooking Oil 1L Pouch', 'sku' => 'KIR-OIL-1L', 'unit' => 'pouch', 'purchase' => 480, 'sale' => 540],
                    ['category' => 'Beverages & Dairy', 'name' => 'Tapal Danedar Tea 190g', 'sku' => 'KIR-TEA-190G', 'unit' => 'pack', 'purchase' => 390, 'sale' => 440],
                    ['category' => 'Beverages & Dairy', 'name' => 'Olpers Milk 1L', 'sku' => 'KIR-MILK-1L', 'unit' => 'carton', 'purchase' => 270, 'sale' => 300],
                    ['category' => 'Household', 'name' => 'Surf Excel 500g', 'sku' => 'KIR-SURF-500G', 'unit' => 'pack', 'purchase' => 290, 'sale' => 340],
                ],
            ],
            [
                'name' => 'Medical / Pharmacy',
                'slug' => 'medical-pharmacy',
                'description' => 'OTC medicines, syrups, first aid, and personal healthcare items.',
                'categories' => ['Pain & Fever', 'Vitamins & Supplements', 'First Aid'],
                'products' => [
                    ['category' => 'Pain & Fever', 'name' => 'Panadol 500mg Strip (10 Tabs)', 'sku' => 'MED-PAN-500', 'unit' => 'strip', 'purchase' => 28, 'sale' => 35],
                    ['category' => 'Pain & Fever', 'name' => 'Brufen 400mg Strip', 'sku' => 'MED-BRU-400', 'unit' => 'strip', 'purchase' => 45, 'sale' => 60],
                    ['category' => 'Vitamins & Supplements', 'name' => 'Surbex Z Pack (30 Tabs)', 'sku' => 'MED-SURBEX-30', 'unit' => 'bottle', 'purchase' => 380, 'sale' => 460],
                    ['category' => 'Vitamins & Supplements', 'name' => 'ORS Sachet Lemon', 'sku' => 'MED-ORS-01', 'unit' => 'sachet', 'purchase' => 25, 'sale' => 40],
                    ['category' => 'First Aid', 'name' => 'Pyodine Solution 60ml', 'sku' => 'MED-PYO-60', 'unit' => 'bottle', 'purchase' => 110, 'sale' => 150],
                ],
            ],
            [
                'name' => 'Mobile & Accessories',
                'slug' => 'mobile-accessories',
                'description' => 'Chargers, cables, handsfree, protectors, and mobile covers.',
                'categories' => ['Chargers & Cables', 'Audio & Handsfree', 'Cases & Protectors'],
                'products' => [
                    ['category' => 'Chargers & Cables', 'name' => 'Fast Charger 20W Type-C', 'sku' => 'MOB-CHG-20W', 'unit' => 'pcs', 'purchase' => 650, 'sale' => 950],
                    ['category' => 'Chargers & Cables', 'name' => 'Type-C Braided Data Cable 1m', 'sku' => 'MOB-CBL-TC1', 'unit' => 'pcs', 'purchase' => 180, 'sale' => 350],
                    ['category' => 'Audio & Handsfree', 'name' => 'Wired Handsfree 3.5mm', 'sku' => 'MOB-HF-35', 'unit' => 'pcs', 'purchase' => 220, 'sale' => 450],
                    ['category' => 'Audio & Handsfree', 'name' => 'Wireless Earbuds Pro', 'sku' => 'MOB-EBD-PRO', 'unit' => 'box', 'purchase' => 1850, 'sale' => 2600],
                    ['category' => 'Cases & Protectors', 'name' => '9D Tempered Glass Protector', 'sku' => 'MOB-GLS-9D', 'unit' => 'pcs', 'purchase' => 80, 'sale' => 250],
                ],
            ],
            [
                'name' => 'Garments',
                'slug' => 'garments',
                'description' => 'Ready-to-wear menswear, womenswear, and kids apparel.',
                'categories' => ['Men Wear', 'Women Wear', 'Kids Wear'],
                'products' => [
                    ['category' => 'Men Wear', 'name' => 'Cotton Shalwar Kameez Suit', 'sku' => 'GAR-MEN-SK', 'unit' => 'suit', 'purchase' => 1800, 'sale' => 2650],
                    ['category' => 'Men Wear', 'name' => 'Polo T-Shirt Cotton', 'sku' => 'GAR-MEN-POLO', 'unit' => 'pcs', 'purchase' => 650, 'sale' => 1100],
                    ['category' => 'Women Wear', 'name' => '3-Piece Lawn Unstitched Suit', 'sku' => 'GAR-WMN-LAWN', 'unit' => 'suit', 'purchase' => 2400, 'sale' => 3500],
                    ['category' => 'Women Wear', 'name' => 'Embroidered Kurti', 'sku' => 'GAR-WMN-KURTI', 'unit' => 'pcs', 'purchase' => 1200, 'sale' => 1850],
                    ['category' => 'Kids Wear', 'name' => 'Kids Cotton T-Shirt & Shorts Set', 'sku' => 'GAR-KID-SET', 'unit' => 'set', 'purchase' => 550, 'sale' => 950],
                ],
            ],
        ];

        foreach ($catalog as $typeData) {
            $shopType = ShopType::updateOrCreate(
                ['slug' => $typeData['slug']],
                [
                    'name' => $typeData['name'],
                    'description' => $typeData['description'],
                    'is_active' => true,
                ],
            );

            $categoryMap = [];
            foreach ($typeData['categories'] as $categoryName) {
                $catSlug = Str::slug($categoryName);
                $category = GlobalCategory::updateOrCreate(
                    [
                        'shop_type_id' => $shopType->id,
                        'slug' => $catSlug,
                    ],
                    [
                        'name' => $categoryName,
                        'is_active' => true,
                    ],
                );
                $categoryMap[$categoryName] = $category->id;
            }

            foreach ($typeData['products'] as $productData) {
                $prodSlug = Str::slug($productData['name']);
                GlobalProduct::updateOrCreate(
                    [
                        'shop_type_id' => $shopType->id,
                        'slug' => $prodSlug,
                    ],
                    [
                        'global_category_id' => $categoryMap[$productData['category']] ?? null,
                        'name' => $productData['name'],
                        'sku' => $productData['sku'],
                        'unit' => $productData['unit'],
                        'default_purchase_price' => $productData['purchase'],
                        'default_sale_price' => $productData['sale'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
