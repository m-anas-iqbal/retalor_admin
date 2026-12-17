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
        $now = now();

        foreach ($this->shopTypeDefinitions() as $def) {
            $shopType = ShopType::updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_active' => true,
                ],
            );

            $categoryIds = [];
            foreach ($def['categories'] as $catName) {
                $category = GlobalCategory::updateOrCreate(
                    [
                        'shop_type_id' => $shopType->id,
                        'slug' => Str::slug($catName),
                    ],
                    [
                        'name' => $catName,
                        'is_active' => true,
                    ],
                );
                $categoryIds[$catName] = $category->id;
            }

            $rows = [];
            $seenSlugs = [];
            $seq = 1;

            foreach ($def['items'] as $item) {
                [$catName, $baseName, $variants, $unit, $baseBuy, $baseSell] = $item;
                $catId = $categoryIds[$catName] ?? null;

                foreach ($variants as $vIdx => $variant) {
                    $label = is_array($variant) ? $variant[0] : $variant;
                    $mult = is_array($variant) ? (float) $variant[1] : (1 + ($vIdx * 0.25));
                    $unitOverride = is_array($variant) && isset($variant[2]) ? $variant[2] : $unit;

                    $fullName = $label === '' ? $baseName : "{$baseName} — {$label}";
                    $slug = Str::slug($fullName);

                    if (isset($seenSlugs[$slug])) {
                        continue;
                    }
                    $seenSlugs[$slug] = true;

                    $buy = round(max($baseBuy * $mult, 5), 2);
                    $sell = round(max($baseSell * $mult, $buy + 5), 2);
                    $sku = strtoupper($def['sku_prefix']).'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                    $seq++;

                    $rows[] = [
                        'shop_type_id' => $shopType->id,
                        'global_category_id' => $catId,
                        'name' => $fullName,
                        'slug' => $slug,
                        'sku' => $sku,
                        'description' => null,
                        'default_purchase_price' => $buy,
                        'default_sale_price' => $sell,
                        'unit' => $unitOverride,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                GlobalProduct::upsert(
                    $chunk,
                    ['shop_type_id', 'slug'],
                    ['global_category_id', 'name', 'sku', 'default_purchase_price', 'default_sale_price', 'unit', 'is_active', 'updated_at'],
                );
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function shopTypeDefinitions(): array
    {
        return [
            // 1. Paan & Tobacco Shop (108 items)
            [
                'name' => 'Paan & Tobacco Shop',
                'slug' => 'paan-tobacco-shop',
                'sku_prefix' => 'PAN',
                'description' => 'Paan varieties, chalia, supari, cigarettes, cold drinks, nimko, and lighters.',
                'categories' => [
                    'Paan Varieties',
                    'Supari & Chalia',
                    'Cigarettes & Tobacco',
                    'Cold Drinks & Juices',
                    'Snacks & Confectionery',
                    'Lighters & Accessories',
                ],
                'items' => [
                    // Paan Varieties (18)
                    ['Paan Varieties', 'Meetha Paan', [['Regular', 1.0], ['Special Gulkand', 1.5], ['Double Dry Fruit', 2.0]], 'pcs', 40, 70],
                    ['Paan Varieties', 'Sada Paan', [['Regular', 1.0], ['Saunf Special', 1.2], ['Katha Extra', 1.3]], 'pcs', 25, 50],
                    ['Paan Varieties', 'Shahi Paan', [['Silver Foil', 1.0], ['Royal Dry Fruit', 1.5], ['Gift Box (2 pcs)', 2.8, 'box']], 'pcs', 70, 120],
                    ['Paan Varieties', 'Zarda Paan', [['Baba 120', 1.0], ['Ratna 300', 1.25], ['Tulsi 00', 1.4]], 'pcs', 55, 95],
                    ['Paan Varieties', 'Chocolate Paan', [['Classic', 1.0], ['KitKat Crunch', 1.4], ['Nutella Special', 1.7]], 'pcs', 80, 140],
                    ['Paan Varieties', 'Fire Paan', [['Classic Flame', 1.0], ['Mint Ice Fire', 1.25], ['Shahi Fire', 1.5]], 'pcs', 90, 160],
                    // Supari & Chalia (18)
                    ['Supari & Chalia', 'Tulsi Chalia', [['Small Pack', 1.0], ['Medium Pack', 1.8], ['Family Box', 4.5, 'box']], 'pack', 15, 25],
                    ['Supari & Chalia', 'Shahi Supari', [['Sachet', 1.0], ['Pouch', 2.0], ['Jar (20 pcs)', 9.0, 'jar']], 'pack', 12, 20],
                    ['Supari & Chalia', 'Meethi Chalia', [['Regular', 1.0], ['Elaichi Flavour', 1.3], ['Rose Flavour', 1.3]], 'pack', 15, 25],
                    ['Supari & Chalia', 'Rajnigandha Pan Masala', [['Sachet', 1.0], ['Small Tin', 4.0, 'tin'], ['Large Tin', 7.5, 'tin']], 'pack', 30, 50],
                    ['Supari & Chalia', 'Saunf Mix Mouth Freshener', [['Mini Pack', 1.0], ['Sugar Coated', 1.5], ['Silver Coated', 2.2]], 'pack', 15, 30],
                    ['Supari & Chalia', 'Baba 120 Zarda', [['Mini Tin', 1.0], ['Standard Tin', 2.0], ['Large Tin', 3.5]], 'tin', 120, 180],
                    // Cigarettes & Tobacco (24)
                    ['Cigarettes & Tobacco', 'Gold Leaf', [['10s Pack', 1.0], ['20s Pack', 1.95], ['Switch 20s', 2.1], ['Carton (10 Packs)', 19.0, 'carton']], 'pack', 260, 300],
                    ['Cigarettes & Tobacco', 'Capstan by Pall Mall', [['Original 20s', 1.0], ['International 20s', 1.15], ['Carton (10 Packs)', 9.8, 'carton']], 'pack', 210, 240],
                    ['Cigarettes & Tobacco', 'Morven Gold', [['20s Pack', 1.0], ['Classic 20s', 1.05], ['Carton (10 Packs)', 9.8, 'carton']], 'pack', 200, 230],
                    ['Cigarettes & Tobacco', 'Dunhill', [['Switch 20s', 1.0], ['International 20s', 1.1], ['Fine Cut 20s', 1.15]], 'pack', 520, 580],
                    ['Cigarettes & Tobacco', 'Marlboro', [['Red 20s', 1.0], ['Gold 20s', 1.05], ['Double Ice 20s', 1.15]], 'pack', 560, 620],
                    ['Cigarettes & Tobacco', 'Benson & Hedges', [['Gold 20s', 1.0], ['Blue 20s', 1.0], ['Switch 20s', 1.08]], 'pack', 530, 590],
                    ['Cigarettes & Tobacco', 'Red & White', [['20s Pack', 1.0], ['Gold 20s', 1.05]], 'pack', 180, 210],
                    ['Cigarettes & Tobacco', 'Classic & K2', [['Classic 20s', 1.0], ['K2 Filter 20s', 0.9], ['Diplomat 20s', 0.95]], 'pack', 170, 200],
                    // Cold Drinks & Juices (18)
                    ['Cold Drinks & Juices', 'Sting Energy Drink', [['300ml Bottle', 1.0], ['500ml Bottle', 1.45], ['250ml Can', 1.35, 'can']], 'bottle', 85, 110],
                    ['Cold Drinks & Juices', 'Pepsi', [['250ml Glass', 1.0], ['345ml PET', 1.25], ['500ml PET', 1.55], ['1.5L Bottle', 2.9]], 'bottle', 55, 75],
                    ['Cold Drinks & Juices', 'Coca-Cola', [['250ml Glass', 1.0], ['345ml PET', 1.25], ['500ml PET', 1.55], ['1.5L Bottle', 2.9]], 'bottle', 55, 75],
                    ['Cold Drinks & Juices', 'Sprite & 7Up', [['Sprite 500ml', 1.0], ['7Up 500ml', 1.0], ['Mountain Dew 500ml', 1.05]], 'bottle', 85, 110],
                    ['Cold Drinks & Juices', 'Red Bull & Energy', [['Red Bull 250ml Can', 1.0], ['Red Bull Sugarfree', 1.05], ['Rooh Afza Chilled Glass', 0.25, 'glass']], 'can', 390, 450],
                    ['Cold Drinks & Juices', 'Nestle Mineral Water', [['500ml', 1.0], ['1.5L', 1.8]], 'bottle', 45, 70],
                    // Snacks & Confectionery (18)
                    ['Snacks & Confectionery', 'Lays Chips', [['Salted Rs 50', 1.0], ['Masala Rs 50', 1.0], ['French Cheese Rs 100', 2.0]], 'pack', 42, 50],
                    ['Snacks & Confectionery', 'Kurkure', [['Chutney Chaska Rs 50', 1.0], ['Red Chilli Rs 50', 1.0], ['Family Pack Rs 100', 2.0]], 'pack', 42, 50],
                    ['Snacks & Confectionery', 'Karachi Nimko', [['Mix Nimko 100g', 1.0], ['Daal Moth 100g', 1.15], ['Spicy Peanuts 100g', 1.25]], 'pack', 75, 100],
                    ['Snacks & Confectionery', 'Mentos & Mints', [['Mentos Mint Roll', 1.0], ['Mentos Fruit Roll', 1.0], ['Polo Mint Roll', 0.9]], 'roll', 40, 55],
                    ['Snacks & Confectionery', 'Halls & Lozenges', [['Halls Menthol', 1.0], ['Halls Honey Lemon', 1.0], ['Strepsils Strip', 2.5, 'strip']], 'pack', 35, 50],
                    ['Snacks & Confectionery', 'Bubble Gum & Candy', [['Ding Dong Pack (5 pcs)', 1.0], ['Fresh Up Gum', 1.2], ['Chili Mili Pack', 1.0]], 'pack', 22, 35],
                    // Lighters & Accessories (12)
                    ['Lighters & Accessories', 'Bic Lighter', [['Small', 1.0], ['Large', 1.4], ['Pack of 5', 5.0, 'pack']], 'pcs', 95, 140],
                    ['Lighters & Accessories', 'Cricket Lighter', [['Standard', 1.0], ['Electronic', 1.35], ['Windproof Torch', 2.6]], 'pcs', 80, 120],
                    ['Lighters & Accessories', 'Matchbox', [['Kite Single', 1.0], ['Olympia Single', 1.0], ['Bundle (10 Boxes)', 9.0, 'bundle']], 'box', 8, 15],
                    ['Lighters & Accessories', 'Pocket Tissue & Wipes', [['Rose Petal Pocket Pack', 1.0], ['Wet Wipes 10s', 2.2], ['Ashtray Metal', 5.5, 'pcs']], 'pack', 25, 45],
                ],
            ],

            // 2. General Store / Kiryana (108 items)
            [
                'name' => 'General Store / Kiryana',
                'slug' => 'general-store',
                'sku_prefix' => 'KIR',
                'description' => 'Everyday Pakistani grocery, atta, rice, cooking oil, tea, spices, biscuits, and home care.',
                'categories' => [
                    'Atta, Rice & Daal',
                    'Cooking Oil & Ghee',
                    'Tea, Milk & Beverages',
                    'Spices & Masalas',
                    'Biscuits & Snacks',
                    'Soaps & Home Care',
                ],
                'items' => [
                    // Atta, Rice & Daal (18)
                    ['Atta, Rice & Daal', 'Chakki Atta', [['5kg Bag', 1.0], ['10kg Bag', 1.95], ['20kg Bag', 3.85]], 'bag', 620, 700],
                    ['Atta, Rice & Daal', 'Fine Maida & Suji', [['Maida 1kg', 1.0], ['Suji 1kg', 1.05], ['Besan 1kg', 1.8]], 'kg', 165, 200],
                    ['Atta, Rice & Daal', 'Super Kernel Basmati Rice', [['1kg Pack', 1.0], ['2kg Pack', 1.95], ['5kg Bag', 4.8, 'bag']], 'kg', 320, 380],
                    ['Atta, Rice & Daal', 'Sella Basmati Rice', [['1kg', 1.0], ['5kg Bag', 4.85, 'bag'], ['10kg Bag', 9.6, 'bag']], 'kg', 310, 360],
                    ['Atta, Rice & Daal', 'Daal Chana & Masoor', [['Daal Chana 1kg', 1.0], ['Daal Masoor 1kg', 1.1], ['Daal Moong 1kg', 1.15]], 'kg', 270, 320],
                    ['Atta, Rice & Daal', 'White Sugar & Gur', [['White Sugar 1kg', 1.0], ['White Sugar 5kg', 4.9, 'bag'], ['Desi Gur 1kg', 1.45]], 'kg', 142, 160],
                    // Cooking Oil & Ghee (18)
                    ['Cooking Oil & Ghee', 'Dalda Cooking Oil', [['1L Pouch', 1.0], ['3L Bottle', 3.05, 'bottle'], ['5L Tin', 5.1, 'tin']], 'pouch', 510, 560],
                    ['Cooking Oil & Ghee', 'Sufi Cooking Oil', [['1L Pouch', 1.0], ['3L Bottle', 3.05, 'bottle'], ['5L Can', 5.05, 'can']], 'pouch', 495, 545],
                    ['Cooking Oil & Ghee', 'Mezan Canola Oil', [['1L Pouch', 1.0], ['3L Bottle', 3.0, 'bottle'], ['5L Tin', 5.0, 'tin']], 'pouch', 485, 535],
                    ['Cooking Oil & Ghee', 'Habib Banaspati Ghee', [['1kg Pouch', 1.0], ['2.5kg Tin', 2.55, 'tin'], ['5kg Tin', 5.05, 'tin']], 'pack', 490, 540],
                    ['Cooking Oil & Ghee', 'Kashmir Banaspati Ghee', [['1kg Pouch', 1.0], ['2.5kg Tin', 2.55, 'tin'], ['5kg Tin', 5.05, 'tin']], 'pack', 485, 535],
                    ['Cooking Oil & Ghee', 'Desi Ghee & Olive Oil', [['Nurpur Desi Ghee 500g', 1.0, 'jar'], ['Olpers Desi Ghee 1kg', 1.95, 'jar'], ['Olive Oil 500ml', 1.6, 'bottle']], 'jar', 1150, 1320],
                    // Tea, Milk & Beverages (18)
                    ['Tea, Milk & Beverages', 'Tapal Danedar Tea', [['95g Pack', 1.0], ['190g Pack', 1.95], ['430g Pack', 4.3], ['900g Family', 8.8]], 'pack', 205, 235],
                    ['Tea, Milk & Beverages', 'Lipton Yellow Label', [['95g Pack', 1.0], ['190g Pack', 1.95], ['450g Pack', 4.4]], 'pack', 210, 240],
                    ['Tea, Milk & Beverages', 'Olpers Milk', [['250ml Pack', 1.0], ['1L Carton', 3.35, 'carton'], ['1.5L Carton', 4.9, 'carton']], 'pack', 82, 95],
                    ['Tea, Milk & Beverages', 'Nestle MilkPak', [['250ml Pack', 1.0], ['1L Carton', 3.4, 'carton'], ['Cream 200ml', 2.4]], 'pack', 82, 95],
                    ['Tea, Milk & Beverages', 'Everyday Tea Whitener', [['Sachet 15g', 1.0], ['200g Pack', 8.5], ['400g Pack', 16.5]], 'pack', 26, 35],
                    ['Tea, Milk & Beverages', 'Rooh Afza & Tang', [['Rooh Afza 800ml', 1.0, 'bottle'], ['Jam-e-Shirin 800ml', 0.98, 'bottle'], ['Tang Orange 375g', 1.15, 'pack']], 'bottle', 390, 460],
                    // Spices & Masalas (18)
                    ['Spices & Masalas', 'Shan Recipe Masala', [['Biryani 50g', 1.0], ['Karahi 50g', 1.0], ['Nihari 60g', 1.05], ['Korma 50g', 1.0]], 'box', 115, 140],
                    ['Spices & Masalas', 'National Recipe Masala', [['Biryani 50g', 1.0], ['Tikka 50g', 1.0], ['Chaat Masala 100g', 1.25]], 'box', 110, 135],
                    ['Spices & Masalas', 'Red Chilli & Turmeric', [['Red Chilli Powder 200g', 1.0], ['Haldi Powder 200g', 0.9], ['Coriander Powder 200g', 0.85]], 'pack', 210, 260],
                    ['Spices & Masalas', 'National Iodized Salt', [['800g Pack', 1.0], ['Pink Salt 400g', 1.6]], 'pack', 55, 70],
                    ['Spices & Masalas', 'Ketchup & Pickles', [['National Tomato Ketchup 800g', 1.0, 'pouch'], ['Chilli Garlic Sauce 800g', 1.08, 'pouch'], ['Mixed Achar 400g Jar', 1.25, 'jar']], 'pouch', 320, 390],
                    ['Spices & Masalas', 'Whole Spices', [['Zeera White 100g', 1.0], ['Black Pepper 100g', 1.1], ['Garam Masala 100g', 0.95]], 'pack', 240, 310],
                    // Biscuits & Snacks (18)
                    ['Biscuits & Snacks', 'LU Biscuits', [['Sooper Half Roll', 1.0], ['Sooper Family Pack', 2.2], ['Prince Half Roll', 1.0], ['Tuc Half Roll', 1.0]], 'pack', 42, 50],
                    ['Biscuits & Snacks', 'Peek Freans Biscuits', [['Rio Half Roll', 1.0], ['Gluco Family Pack', 1.8], ['Party Pik Half Roll', 1.0], ['Peanut Pik', 1.05]], 'pack', 42, 50],
                    ['Biscuits & Snacks', 'Knorr Noodles', [['Chatpatta Single', 1.0], ['Chicken Single', 1.0], ['4-Pack Bundle', 3.85]], 'pack', 52, 65],
                    ['Biscuits & Snacks', 'Dawn Bread & Rusk', [['Milky Bread Large', 1.0], ['Bran Bread', 1.15], ['Cake Rusk 250g', 1.45]], 'pack', 155, 190],
                    ['Biscuits & Snacks', 'Breakfast & Jams', [['National Mango Jam 440g', 1.0, 'jar'], ['Blue Band Margarine 250g', 1.2], ['Nutella 350g', 3.6, 'jar']], 'jar', 320, 390],
                    // Soaps & Home Care (18)
                    ['Soaps & Home Care', 'Surf Excel Washing Powder', [['99g Pack', 1.0], ['500g Pack', 4.6], ['1kg Pack', 8.9]], 'pack', 65, 80],
                    ['Soaps & Home Care', 'Ariel & Bonus Detergent', [['Ariel 500g', 1.0], ['Ariel 1kg', 1.95], ['Bonus Tristar 1kg', 1.35]], 'pack', 295, 350],
                    ['Soaps & Home Care', 'Bath Soaps', [['Lux 120g', 1.0], ['Lifebuoy Total 115g', 0.92], ['Dettol Original 115g', 1.15], ['Safeguard 115g', 1.08]], 'pcs', 115, 145],
                    ['Soaps & Home Care', 'Dishwash & Cleaners', [['Lemon Max Bar', 1.0], ['Lemon Max Liquid 475ml', 3.2, 'bottle'], ['Harpic Toilet Cleaner 500ml', 4.2, 'bottle']], 'pcs', 75, 95],
                    ['Soaps & Home Care', 'Toothpaste & Shampoo', [['Colgate Maximum 75g', 1.0], ['Sunsilk Shampoo 185ml', 2.4, 'bottle'], ['Head & Shoulders 185ml', 2.9, 'bottle'], ['LifeBuoy Shampoo 185ml', 2.1, 'bottle']], 'pcs', 165, 210],
                    ['Soaps & Home Care', 'Mosquito & Air Care', [['Mortein Coil Pack', 1.0], ['Mortein Liquid Refill', 3.2]], 'pack', 110, 140],
                ],
            ],

            // 3. Medical / Pharmacy (108 items)
            [
                'name' => 'Medical / Pharmacy',
                'slug' => 'medical-pharmacy',
                'sku_prefix' => 'MED',
                'description' => 'OTC medicines, antibiotics, vitamins, first aid, baby care, and syrups.',
                'categories' => [
                    'Pain & Fever',
                    'Antibiotics & Cold',
                    'Vitamins & Supplements',
                    'First Aid & Surgical',
                    'Baby & Personal Care',
                    'Syrups & Drops',
                ],
                'items' => [
                    // Pain & Fever (18)
                    ['Pain & Fever', 'Panadol', [['500mg Strip (10s)', 1.0], ['Extra Strip (10s)', 1.3], ['CF Strip (10s)', 1.5], ['Box (200 Tabs)', 18.0, 'box']], 'strip', 30, 40],
                    ['Pain & Fever', 'Brufen', [['200mg Strip', 1.0], ['400mg Strip', 1.4], ['600mg Strip', 1.8]], 'strip', 38, 50],
                    ['Pain & Fever', 'Disprin & Ponstan', [['Disprin Regular Strip', 1.0], ['Ponstan 250mg Strip', 1.5], ['Ponstan Forte 500mg', 2.1]], 'strip', 28, 40],
                    ['Pain & Fever', 'Voltaren & Dicloran', [['Dicloran 50mg Strip', 1.0], ['Voltaren 50mg Strip', 1.6], ['Dicloran Gel 20g', 2.4, 'tube']], 'strip', 85, 115],
                    ['Pain & Fever', 'Nuberol Forte & Flexin', [['Nuberol Forte Strip', 1.0], ['Caflam 50mg Strip', 1.35], ['Risek 20mg Caps', 1.9]], 'strip', 110, 145],
                    ['Pain & Fever', 'Pain Relief Balms', [['Wintogeno Balm 25g', 1.0], ['Fastum Gel 30g', 2.1]], 'tube', 180, 240],
                    // Antibiotics & Cold (18)
                    ['Antibiotics & Cold', 'Augmentin', [['375mg Pack (6s)', 1.0], ['625mg Pack (6s)', 1.45], ['1g Pack (6s)', 1.95]], 'pack', 220, 275],
                    ['Antibiotics & Cold', 'Azomax & Ciproxin', [['Azomax 250mg (6s)', 1.0], ['Azomax 500mg (6s)', 1.75], ['Ciproxin 500mg (10s)', 2.1]], 'pack', 260, 325],
                    ['Antibiotics & Cold', 'Amoxil & Flagyl', [['Amoxil 500mg Strip', 1.0], ['Flagyl 400mg Strip', 0.55], ['Entamizole DS Strip', 0.9]], 'strip', 95, 125],
                    ['Antibiotics & Cold', 'Allergy & Flu Relief', [['Rigix 10mg Strip', 1.0], ['Softin 10mg Strip', 1.1], ['Arinac Forte Strip', 1.35]], 'strip', 95, 130],
                    ['Antibiotics & Cold', 'Cough & Throat', [['Strepsils Honey Strip', 1.0], ['Joshanda Sachet', 0.35, 'sachet'], ['Vicks VapoRub 25g', 2.1, 'jar']], 'strip', 85, 115],
                    ['Antibiotics & Cold', 'Gastric & Antacids', [['Gaviscon Sachet', 1.0, 'sachet'], ['Eno Regular Sachet', 0.5, 'sachet'], ['Motilium 10mg Strip', 1.4]], 'strip', 55, 75],
                    // Vitamins & Supplements (18)
                    ['Vitamins & Supplements', 'Surbex Z', [['Bottle (30 Tabs)', 1.0], ['Strip (10 Tabs)', 0.36, 'strip']], 'bottle', 390, 470],
                    ['Vitamins & Supplements', 'Cac-1000 Plus', [['Orange Tube (10s)', 1.0], ['Mango Tube (10s)', 1.0], ['Lemon Tube (10s)', 1.0]], 'tube', 240, 295],
                    ['Vitamins & Supplements', 'SunnyD & Vitamin D', [['SunnyD 200,000 IU Cap', 1.0], ['Indrop-D Ampoule', 1.2], ['Ossobon-D Strip', 1.35]], 'pack', 160, 210],
                    ['Vitamins & Supplements', 'Iron & Folic Acid', [['Fefol Vit Strip', 1.0], ['Iberet Folic 500 Strip', 1.8], ['Sangobion Caps Strip', 1.6]], 'strip', 120, 160],
                    ['Vitamins & Supplements', 'Neurobion & B-Complex', [['Neurobion Tabs Strip', 1.0], ['Methycobal Strip', 1.4], ['Evion 400mg Strip', 0.85]], 'strip', 145, 190],
                    ['Vitamins & Supplements', 'ORS & Electrolytes', [['ORS Lemon Sachet', 1.0], ['ORS Orange Sachet', 1.0], ['Pedialyte 500ml', 4.5, 'bottle'], ['Zincat OD Strip', 2.8, 'strip']], 'sachet', 28, 42],
                    // First Aid & Surgical (18)
                    ['First Aid & Surgical', 'Pyodine Antiseptic', [['Solution 60ml', 1.0], ['Solution 120ml', 1.85], ['Scrub 60ml', 1.3]], 'bottle', 110, 150],
                    ['First Aid & Surgical', 'Bandages & Plasters', [['Saniplast Strip (10s)', 1.0], ['Crepe Bandage 4 inch', 2.4, 'roll'], ['Cotton Bandage 3 inch', 1.2, 'roll']], 'pack', 45, 70],
                    ['First Aid & Surgical', 'Cotton & Gauze', [['Surgical Cotton 100g', 1.0], ['Sterile Gauze Pads', 1.3], ['Micropore Tape 1 inch', 1.4, 'roll']], 'pack', 95, 140],
                    ['First Aid & Surgical', 'Dettol & Alcohol', [['Dettol Antiseptic 100ml', 1.0], ['Spirit 100ml', 0.65], ['Alcohol Swabs (10s)', 0.55, 'pack']], 'bottle', 190, 245],
                    ['First Aid & Surgical', 'Masks & Gloves', [['Surgical Mask 3-Ply (10s)', 1.0], ['Latex Gloves Pair', 0.6, 'pair'], ['Disposable Syringe 5cc', 0.3, 'pcs']], 'pack', 70, 110],
                    ['First Aid & Surgical', 'Diagnostics', [['Digital Thermometer', 1.0], ['Glucometer Strips (25s)', 3.8, 'box'], ['Pregnancy Test Strip', 0.25]], 'pcs', 350, 480],
                    // Baby & Personal Care (18)
                    ['Baby & Personal Care', 'Pampers Diapers', [['Small Pack (10s)', 1.0], ['Medium Pack (20s)', 1.95], ['Large Pack (20s)', 2.1]], 'pack', 480, 580],
                    ['Baby & Personal Care', 'Baby Formula Milk', [['Lactogen 1 (400g)', 1.0], ['Nan Pro 1 (400g)', 1.45], ['Cerelac Wheat (175g)', 0.42]], 'tin', 1350, 1580],
                    ['Baby & Personal Care', 'Baby Hygiene', [['Baby Wipes 72s', 1.0], ['Sudocrem 60g', 3.2, 'jar'], ['Johnson Baby Lotion 200ml', 2.1, 'bottle']], 'pack', 220, 290],
                    ['Baby & Personal Care', 'Oral & Skin Care', [['Sensodyne Rapid 75g', 1.0], ['Polyfax Skin Ointment', 0.45, 'tube'], ['Betnovate-N Cream', 0.55, 'tube']], 'tube', 290, 360],
                    ['Baby & Personal Care', 'Sanitary & Personal', [['Always Ultra Pack', 1.0], ['Hand Sanitizer 100ml', 0.75, 'bottle'], ['Vaseline Petroleum Jelly 100ml', 0.9, 'jar']], 'pack', 260, 330],
                    ['Baby & Personal Care', 'Eye & Ear Care', [['Tobrex Eye Drops', 1.0], ['Soda Glycerine Ear Drops', 0.45], ['Xynosine Nasal Spray', 0.65]], 'bottle', 195, 255],
                    // Syrups & Drops (18)
                    ['Syrups & Drops', 'Fever Syrups (Kids)', [['Panadol Syrup 60ml', 1.0], ['Calpol Syrup 60ml', 1.05], ['Brufen Syrup 120ml', 1.35]], 'bottle', 105, 140],
                    ['Syrups & Drops', 'Cough Syrups', [['Hydryllin Syrup 120ml', 1.0], ['Acefyl Syrup 125ml', 1.15], ['Sualin Syrup 120ml', 1.25], ['Prospan Ivy Syrup', 4.2]], 'bottle', 130, 175],
                    ['Syrups & Drops', 'Stomach & Colic', [['Gaviscon Liquid 120ml', 1.0], ['Woodwards Gripe Water', 0.65], ['Infacol Drops', 1.4]], 'bottle', 240, 305],
                    ['Syrups & Drops', 'Antibiotic Suspensions', [['Augmentin Duo 156mg', 1.0], ['Amoxil 125mg Suspension', 0.65], ['Flagyl Suspension 120ml', 0.55]], 'bottle', 220, 280],
                    ['Syrups & Drops', 'Vitamin Syrups', [['Vidaylin Syrup 120ml', 1.0], ['Lysovit Syrup 120ml', 0.9], ['Sangobion Syrup 120ml', 1.35]], 'bottle', 210, 275],
                    ['Syrups & Drops', 'Allergy Syrups', [['Rigix Syrup 60ml', 1.0], ['Phenergan Syrup 120ml', 0.85]], 'bottle', 110, 150],
                ],
            ],

            // 4. Mobile & Accessories (108 items)
            [
                'name' => 'Mobile & Accessories',
                'slug' => 'mobile-accessories',
                'sku_prefix' => 'MOB',
                'description' => 'Chargers, cables, earbuds, cases, tempered glass, power banks, and storage.',
                'categories' => [
                    'Chargers & Adapters',
                    'Cables & OTG',
                    'Audio & Earbuds',
                    'Protectors & Cases',
                    'Power Banks & Batteries',
                    'Memory & Gadgets',
                ],
                'items' => [
                    // Chargers & Adapters (18)
                    ['Chargers & Adapters', 'Fast Wall Charger', [['18W USB-A', 1.0], ['20W PD Type-C', 1.3], ['33W Turbo', 1.8], ['65W GaN Dual-Port', 3.4]], 'pcs', 480, 750],
                    ['Chargers & Adapters', 'Samsung Super Fast Adapter', [['25W Type-C', 1.0], ['45W Type-C', 1.65]], 'pcs', 950, 1450],
                    ['Chargers & Adapters', 'iPhone PD Adapter', [['20W Type-C Copy', 1.0], ['20W Original Grade', 2.4]], 'pcs', 750, 1200],
                    ['Chargers & Adapters', 'Car Charger', [['Dual USB 3.1A', 1.0], ['38W PD + QC3.0', 1.65], ['FM Transmitter Car Charger', 2.3]], 'pcs', 320, 550],
                    ['Chargers & Adapters', 'Wireless Charging Pad', [['15W Qi Pad', 1.0], ['MagSafe Magnetic Puck', 1.55], ['3-in-1 Stand', 3.1]], 'pcs', 850, 1400],
                    ['Chargers & Adapters', 'Multi-Port Extension Hub', [['4-Port USB Strip', 1.0], ['Universal Travel Adapter', 0.85], ['Desktop 6-Port Charger', 2.2], ['Smart Surge Extension', 1.8]], 'pcs', 680, 1100],
                    // Cables & OTG (18)
                    ['Cables & OTG', 'Type-C Data Cable', [['1m Standard', 1.0], ['1m Braided Fast', 1.45], ['2m Heavy Duty', 1.9], ['6A SuperCharge', 2.2]], 'pcs', 140, 280],
                    ['Cables & OTG', 'iPhone Lightning Cable', [['1m USB-A', 1.0], ['1m USB-C to Lightning PD', 1.6], ['2m Braided', 1.95]], 'pcs', 180, 350],
                    ['Cables & OTG', 'Micro USB Cable', [['1m Fast Charge', 1.0], ['1.5m Braided', 1.4]], 'pcs', 110, 220],
                    ['Cables & OTG', 'Type-C to Type-C Cable', [['60W PD 1m', 1.0], ['100W E-Marker 2m', 1.85]], 'pcs', 220, 420],
                    ['Cables & OTG', 'OTG & Converters', [['Type-C OTG Adapter', 1.0], ['Micro USB OTG', 0.7], ['Type-C to 3.5mm Audio', 1.4], ['Lightning to 3.5mm', 1.75]], 'pcs', 120, 250],
                    ['Cables & OTG', 'AUX & 3-in-1 Cables', [['3.5mm AUX Cable 1m', 1.0], ['3-in-1 Multi Charging Cable', 1.8], ['Magnetic Charging Cable', 2.2]], 'pcs', 150, 300],
                    // Audio & Earbuds (18)
                    ['Audio & Earbuds', 'Wired Handsfree', [['3.5mm Bass Classic', 1.0], ['AKG Tuned 3.5mm', 1.5], ['Type-C Digital Handsfree', 1.9], ['Lightning Handsfree', 2.4]], 'pcs', 180, 380],
                    ['Audio & Earbuds', 'TWS Wireless Earbuds', [['AirPods Pro Clone', 1.0], ['M10 LED Display Buds', 0.85], ['Audionic Airbud 550', 2.2], ['Ronin R-7025 Buds', 2.5]], 'box', 1250, 1950],
                    ['Audio & Earbuds', 'Bluetooth Neckband', [['Magnetic Sport Band', 1.0], ['Fast Charge 30h Band', 1.55], ['ANC Pro Neckband', 2.1]], 'box', 950, 1550],
                    ['Audio & Earbuds', 'Over-Ear Headphones', [['Bluetooth Studio P9', 1.0], ['Gaming RGB Headset', 1.65]], 'box', 1350, 2100],
                    ['Audio & Earbuds', 'Portable Bluetooth Speaker', [['Mini Pocket Speaker', 1.0], ['JBL Style Splashproof', 1.9], ['Karaoke Mic Speaker', 2.4]], 'box', 780, 1300],
                    ['Audio & Earbuds', 'Collar Mic', [['3.5mm Lavalier Mic', 1.0], ['K8 Wireless Type-C Mic', 2.4]], 'pcs', 420, 750],
                    // Protectors & Cases (18)
                    ['Protectors & Cases', 'Tempered Glass Protector', [['9D Full Glue (Samsung)', 1.0], ['9D Full Glue (iPhone)', 1.1], ['9D Full Glue (Tecno/Infinix)', 0.9], ['Privacy Matte Glass', 1.9]], 'pcs', 75, 220],
                    ['Protectors & Cases', 'Hydrogel Screen Sheet', [['Clear HD', 1.0], ['Anti-Glare Matte', 1.25], ['Back Carbon Skin', 1.15]], 'pcs', 110, 300],
                    ['Protectors & Cases', 'Silicone Back Cover', [['Soft Microfiber (iPhone)', 1.0], ['Soft Microfiber (Samsung)', 1.0], ['Clear Shockproof', 0.8], ['MagSafe Clear Case', 1.65]], 'pcs', 160, 380],
                    ['Protectors & Cases', 'Rugged Armor Case', [['Ring Stand Armor', 1.0], ['Slide Camera Shield', 1.25], ['Wallet Flip Leather', 1.45]], 'pcs', 260, 550],
                    ['Protectors & Cases', 'Camera Lens Protector', [['Clear Glass Ring', 1.0], ['Glitter Metal Ring Set', 1.6]], 'pack', 90, 250],
                    ['Protectors & Cases', 'Phone Grip & Strap', [['PopSocket Grip', 1.0], ['Crossbody Phone Lanyard', 1.75]], 'pcs', 80, 200],
                    // Power Banks & Batteries (18)
                    ['Power Banks & Batteries', '10000mAh Power Bank', [['Standard Dual USB', 1.0], ['20W PD Fast Charge', 1.45], ['MagSafe Wireless 10000mAh', 1.85]], 'box', 1850, 2700],
                    ['Power Banks & Batteries', '20000mAh Power Bank', [['22.5W Super Fast', 1.0], ['Built-in Cables Edition', 1.18], ['LED Torch 20000mAh', 1.1]], 'box', 2950, 4200],
                    ['Power Banks & Batteries', '30000mAh Power Bank', [['Heavy Duty 30000mAh', 1.0], ['65W Laptop Power Bank', 2.2]], 'box', 4200, 5800],
                    ['Power Banks & Batteries', 'Replacement Phone Battery', [['Samsung A-Series', 1.0], ['iPhone 11/12/13', 1.45], ['Infinix/Tecno Series', 0.85], ['Nokia BL-5C', 0.25]], 'pcs', 950, 1600],
                    ['Power Banks & Batteries', 'Dry Cells & Coin Batteries', [['AA Alkaline Pack (4s)', 1.0], ['AAA Alkaline Pack (4s)', 1.0], ['CR2032 Watch Cell', 0.35]], 'pack', 160, 260],
                    ['Power Banks & Batteries', 'Mini UPS for WiFi Router', [['12V Router Backup UPS', 1.0], ['Dual 9V/12V Smart UPS', 1.35], ['Solar Mini Power Pack', 1.5]], 'box', 2600, 3600],
                    // Memory & Gadgets (18)
                    ['Memory & Gadgets', 'MicroSD Memory Card', [['32GB Class 10', 1.0], ['64GB Class 10', 1.45], ['128GB High Speed', 2.35]], 'pcs', 550, 850],
                    ['Memory & Gadgets', 'USB Flash Drive', [['32GB Metal USB', 1.0], ['64GB USB 3.0', 1.5], ['128GB Dual Type-C USB', 2.6]], 'pcs', 580, 900],
                    ['Memory & Gadgets', 'Mobile Stands & Holders', [['Foldable Desk Stand', 1.0], ['Dashboard Car Mount', 1.8], ['Bike Handlebar Holder', 2.2], ['Selfie Stick Tripod', 3.4]], 'pcs', 220, 420],
                    ['Memory & Gadgets', 'Smart Watch', [['Ultra 9 Clone Watch', 1.0], ['AMOLED Calling Watch', 1.75], ['Silicone Watch Strap', 0.14]], 'box', 1800, 2900],
                    ['Memory & Gadgets', 'Ring Light & Cooling', [['10-inch Ring Light', 1.0], ['Mobile Gaming Cooler Fan', 0.95], ['Gaming Finger Sleeves (Pair)', 0.1]], 'box', 950, 1550],
                    ['Memory & Gadgets', 'Cleaning & SIM Tools', [['Screen Cleaner Spray Kit', 1.0], ['SIM Ejector + Adapter Kit', 0.45]], 'pack', 160, 300],
                ],
            ],

            // 5. Garments / Clothing (108 items)
            [
                'name' => 'Garments / Clothing',
                'slug' => 'garments-clothing',
                'sku_prefix' => 'GAR',
                'description' => 'Men shalwar kameez, kurtas, polos, jeans, women unstitched & pret, kids wear, and winterwear.',
                'categories' => [
                    'Men Shalwar Kameez & Kurtas',
                    'T-Shirts & Polos',
                    'Jeans & Trousers',
                    'Women Unstitched & Pret',
                    'Kids Wear',
                    'Winter & Accessories',
                ],
                'items' => [
                    // Men Shalwar Kameez & Kurtas (18)
                    ['Men Shalwar Kameez & Kurtas', 'Wash & Wear Suit', [['Medium', 1.0], ['Large', 1.0], ['XL', 1.08], ['Unstitched 4.5m Cut', 0.78]], 'suit', 1950, 2850],
                    ['Men Shalwar Kameez & Kurtas', 'Egyptian Cotton Suit', [['White Medium', 1.0], ['Off-White Large', 1.0], ['Sky Blue XL', 1.05]], 'suit', 2350, 3400],
                    ['Men Shalwar Kameez & Kurtas', 'Embroidered Cotton Kurta', [['Small', 1.0], ['Medium', 1.0], ['Large', 1.05], ['XL', 1.1]], 'pcs', 1350, 2100],
                    ['Men Shalwar Kameez & Kurtas', 'Boski Finish Suit', [['Cream Medium', 1.0], ['Cream Large', 1.0], ['Gift Box Edition', 1.25]], 'suit', 3200, 4600],
                    ['Men Shalwar Kameez & Kurtas', 'Waistcoat (Men)', [['Jamawar Black', 1.0], ['Tropical Navy', 0.9], ['Linen Beige', 0.85], ['Velvet Wedding', 1.35]], 'pcs', 1800, 2800],
                    // T-Shirts & Polos (18)
                    ['T-Shirts & Polos', 'Cotton Crew Neck Tee', [['Black M', 1.0], ['White L', 1.0], ['Navy XL', 1.05], ['Olive Oversized', 1.25]], 'pcs', 520, 950],
                    ['T-Shirts & Polos', 'Pique Polo Shirt', [['Navy M', 1.0], ['Maroon L', 1.0], ['Charcoal XL', 1.05], ['Tipping Collar', 1.15]], 'pcs', 750, 1350],
                    ['T-Shirts & Polos', 'Casual Button-Down Shirt', [['Checkered Cotton', 1.0], ['Oxford Solid White', 1.05], ['Denim Casual Shirt', 1.2], ['Linen Half-Sleeve', 0.95]], 'pcs', 1100, 1850],
                    ['T-Shirts & Polos', 'Gym Dry-Fit Tee', [['Black M', 1.0], ['Grey L', 1.0], ['Sleeveless Tank', 0.8]], 'pcs', 480, 850],
                    ['T-Shirts & Polos', 'Formal Dress Shirt', [['White Slim Fit', 1.0], ['Light Blue Regular', 1.0], ['Striped Executive', 1.1]], 'pcs', 1250, 2100],
                    // Jeans & Trousers (18)
                    ['Jeans & Trousers', 'Stretch Denim Jeans', [['Dark Blue 32', 1.0], ['Dark Blue 34', 1.0], ['Jet Black 32', 1.05], ['Ice Blue 36', 1.08]], 'pcs', 1350, 2250],
                    ['Jeans & Trousers', 'Cotton Chino Pant', [['Khaki 32', 1.0], ['Navy 34', 1.0], ['Olive 36', 1.05]], 'pcs', 1200, 1950],
                    ['Jeans & Trousers', 'Cargo Multi-Pocket Pant', [['Black', 1.0], ['Army Green', 1.05], ['Beige', 1.0]], 'pcs', 1450, 2350],
                    ['Jeans & Trousers', 'Fleece & Cotton Trouser', [['Black Jogger', 1.0], ['Heather Grey', 1.0], ['Zip Pocket Track Pant', 1.1]], 'pcs', 680, 1150],
                    ['Jeans & Trousers', 'Casual Shorts', [['Cotton Chino Shorts', 1.0], ['Dry-Fit Sports Shorts', 0.8]], 'pcs', 550, 950],
                    ['Jeans & Trousers', 'Formal Dress Pant', [['Charcoal Grey', 1.0], ['Black Regular Fit', 1.0], ['Navy Slim Fit', 1.05]], 'pcs', 1300, 2150],
                    // Women Unstitched & Pret (18)
                    ['Women Unstitched & Pret', '3-Piece Printed Lawn Suit', [['Summer Floral', 1.0], ['Digital Geometric', 1.08], ['Chiffon Dupatta Ed.', 1.25], ['Embroidered Front', 1.45]], 'suit', 2250, 3350],
                    ['Women Unstitched & Pret', '2-Piece Lawn Suit', [['Shirt & Trouser', 1.0], ['Shirt & Dupatta', 1.05]], 'suit', 1450, 2250],
                    ['Women Unstitched & Pret', 'Stitched Pret Kurti', [['Printed Lawn S/M', 1.0], ['Embroidered Cotton M/L', 1.35], ['Cambric Long Shirt', 1.2], ['Organza Festive', 1.8]], 'pcs', 1150, 1850],
                    ['Women Unstitched & Pret', 'Women Trousers & Shalwar', [['White Cambric Trouser', 1.0], ['Black Cigarette Pant', 1.05], ['Embroidered Hem Trouser', 1.25]], 'pcs', 580, 950],
                    ['Women Unstitched & Pret', 'Dupatta & Stole', [['Chiffon Crinkle Dupatta', 1.0], ['Lawn Printed Dupatta', 0.9], ['Turkish Cotton Hijab', 0.85]], 'pcs', 480, 850],
                    ['Women Unstitched & Pret', 'Abaya & Gown', [['Nida Classic Black', 1.0], ['Front-Open Embroidered', 1.45]], 'pcs', 2400, 3800],
                    // Kids Wear (18)
                    ['Kids Wear', 'Boys Cotton T-Shirt Set', [['2-4 Years', 1.0], ['5-7 Years', 1.15], ['8-10 Years', 1.3]], 'set', 580, 980],
                    ['Kids Wear', 'Boys Kurta Shalwar', [['4-6 Years', 1.0], ['7-9 Years', 1.18], ['10-12 Years', 1.35]], 'suit', 1050, 1750],
                    ['Kids Wear', 'Girls Printed Frock', [['2-4 Years', 1.0], ['5-7 Years', 1.15], ['8-10 Years', 1.3]], 'pcs', 750, 1300],
                    ['Kids Wear', 'Girls Festive Gharara Suit', [['4-6 Years', 1.0], ['7-9 Years', 1.2], ['10-12 Years', 1.35]], 'suit', 1650, 2650],
                    ['Kids Wear', 'Kids Denim Jeans', [['Toddler 2-4Y', 1.0], ['Junior 5-8Y', 1.2], ['Pre-Teen 9-12Y', 1.35]], 'pcs', 720, 1250],
                    ['Kids Wear', 'Newborn Gift Pack', [['5-Piece Romper Set', 1.0], ['Baby Cotton Blanket', 0.85], ['Kids Tracksuit', 1.15]], 'set', 950, 1550],
                    // Winter & Accessories (18)
                    ['Winter & Accessories', 'Fleece Pullover Hoodie', [['Black M', 1.0], ['Grey L', 1.0], ['Zipper Hoodie XL', 1.18]], 'pcs', 1250, 2150],
                    ['Winter & Accessories', 'Puffer Jacket', [['Men Black', 1.0], ['Men Olive', 1.05], ['Women Long Coat', 1.35]], 'pcs', 2600, 4200],
                    ['Winter & Accessories', 'Woolen Shawl', [['Men Chitrali Patti', 1.0], ['Women Pashmina Print', 0.85], ['Velvet Embroidered', 1.45]], 'pcs', 1350, 2250],
                    ['Winter & Accessories', 'Sweater & Sweatshirt', [['Crewneck Sweatshirt', 1.0], ['V-Neck Knit Sweater', 1.25], ['Kids Fleece Hoodie', 0.75]], 'pcs', 980, 1650],
                    ['Winter & Accessories', 'Belts & Wallets', [['Leather Formal Belt', 1.0], ['Leather Bi-Fold Wallet', 1.2], ['Cotton Socks Pack (3 Pairs)', 0.55, 'pack']], 'pcs', 450, 850],
                    ['Winter & Accessories', 'Caps & Beanies', [['Baseball Cap', 1.0], ['Winter Wool Beanie', 0.85], ['Silk Neck Tie', 1.1]], 'pcs', 280, 550],
                ],
            ],
        ];
    }
}
