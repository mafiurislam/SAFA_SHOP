<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeliveryArea;
use App\Models\HomeSection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $realData = json_decode((string) file_get_contents(database_path('seeders/real_catalog_data.json')), true) ?: [];

        $this->seedAdmin();
        $this->seedSettings();
        $this->seedDeliveryAreas();
        $categories = $this->seedCategories($realData);
        $brands = $this->seedBrands($realData);
        $products = $this->seedProducts($realData, $categories, $brands);
        $this->seedBanners($realData);
        $this->seedHomeSections($categories);
        $this->seedDemoCustomerAndOrders($products);
    }

    private function seedAdmin(): void
    {
        Admin::updateOrCreate(
            ['username' => 'admin123'],
            [
                'name' => 'Store Admin',
                'email' => 'admin@safashop.in',
                'password' => Hash::make('admin12345'),
            ]
        );
    }

    private function seedSettings(): void
    {
        $defaults = [
            'store_name' => 'Safa Shop',
            'logo_path' => '/images/store/safa_logo.jpg',
            'favicon_path' => '/images/store/safa_logo.jpg',
            'support_phone' => '+91-8421150928',
            'footer_phones' => '8421150928',
            'support_email' => 'support@safashop.in',
            'whatsapp_number' => '918421150928',
            'store_address' => 'Begpur, Kalna, Purba Burdwan, West Bengal',
            'primary_color' => '#019147',
            'secondary_color' => '#d52e28',
            'copyright_text' => 'Copyright © 2026 Safa Shop. All Rights Reserved',
            'powered_by_text' => 'Powered By Safa Shop',
            'google_play_url' => '#',
            'app_store_url' => '#',
            'delivery_fee' => '0',
            'free_delivery_above' => '499',
            'cod_enabled' => '1',
            'razorpay_enabled' => '0',
            'razorpay_key_id' => '',
            'razorpay_key_secret' => '',
            'qr_enabled' => '0',
            'qr_image_path' => '',
            'upi_id' => '',
            'upi_payee_name' => 'Safa Shop',
            'shiprocket_enabled' => '0',
            'shiprocket_email' => '',
            'shiprocket_password' => '',
            'shiprocket_pickup_location' => 'Primary',
            'policy_privacy' => 'Safa Shop values your privacy. We collect only your name, mobile number, and delivery address to process and deliver your grocery orders reliably.',
            'policy_refund' => 'Damaged, expired, or missing items are eligible for instant replacement or refund within 24 hours of delivery. Contact 8421150928 for immediate support.',
            'policy_shipping' => 'Orders placed before 6 PM are delivered same day or next day across Begpur, Kalna, and Purba Burdwan service zones. Store pickup is also available.',
            'policy_terms' => 'Prices of fresh fruits and vegetables are subject to daily market fluctuations. By placing an order on Safa Shop, you agree to our standard delivery terms.',
        ];

        foreach ($defaults as $key => $value) {
            SiteSetting::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        Cache::forget('site_settings_all');
    }

    private function seedDeliveryAreas(): void
    {
        $areas = [
            ['area_name' => 'Begpur, Kalna', 'pincode' => '713409'],
            ['area_name' => 'Kalna Town', 'pincode' => '713409'],
            ['area_name' => 'Purba Burdwan', 'pincode' => '713101'],
        ];

        foreach ($areas as $area) {
            DeliveryArea::firstOrCreate($area, ['is_active' => true]);
        }
    }

    private function seedCategories(array $realData): array
    {
        $realCatImages = collect($realData['categories'] ?? [])->pluck('image', 'slug')->toArray();
        $realCurated = collect($realData['curated'] ?? [])->keyBy('slug')->toArray();

        $topCategories = [
            ['name' => 'Fruits & Vegetables', 'slug' => 'fruits-vegetables', 'subs' => [
                ['name' => 'Fresh Fruits'],
                ['name' => 'Fresh Vegetables', 'tab' => 'explore_new', 'sub_label' => 'Vegetables'],
            ]],
            ['name' => 'Staples', 'slug' => 'staples', 'subs' => [
                ['name' => 'Rice & Rice Products', 'curated' => 2, 'curated_slug' => 'rice-rice-products'],
                ['name' => 'Masala & Spices', 'curated' => 4, 'curated_slug' => 'masala-spices'],
                ['name' => 'Oil & Ghee', 'tab' => 'daily_essentials'],
                ['name' => 'Dal & Pulses'],
                ['name' => 'Atta & Flours'],
            ]],
            ['name' => 'Snacks & Namkeens', 'slug' => 'snacks-namkeens', 'subs' => [
                ['name' => 'Chocolates', 'tab' => 'daily_essentials'],
                ['name' => 'Dry Fruits', 'tab' => 'daily_essentials'],
                ['name' => 'Papads & Fryums', 'curated' => 7, 'curated_slug' => 'papads-fryums'],
                ['name' => 'Biscuits & Cookies'],
            ]],
            ['name' => 'Beverages', 'slug' => 'beverages', 'subs' => [
                ['name' => 'Tea & Coffee'],
                ['name' => 'Health Drinks', 'tab' => 'explore_new'],
                ['name' => 'Soft Drinks & Juices'],
            ]],
            ['name' => 'Chilled & Dairy Foods', 'slug' => 'chilled-dairy-foods', 'subs' => [
                ['name' => 'Dairy Products', 'curated' => 3, 'curated_slug' => 'dairy-products'],
                ['name' => 'Bread & Jam', 'curated' => 6, 'curated_slug' => 'bread-jam'],
                ['name' => 'Butter & Cheese'],
                ['name' => 'Paneer & Curd'],
            ]],
            ['name' => 'Ready To Cook', 'slug' => 'ready-to-cook', 'subs' => [
                ['name' => 'Breakfast Cereals', 'curated' => 1, 'curated_slug' => 'breakfast-cereals'],
                ['name' => 'Instant Foods', 'curated' => 5, 'curated_slug' => 'instant-foods'],
                ['name' => 'Noodles & Vermicelli'],
            ]],
            ['name' => 'Ready To Eat', 'slug' => 'ready-to-eat', 'subs' => [
                ['name' => 'Bakery Treats', 'tab' => 'explore_new'],
                ['name' => 'Sauces & Ketchup', 'curated' => 8, 'curated_slug' => 'sauces-ketchup'],
            ]],
            ['name' => 'Baby Care', 'slug' => 'baby-care', 'subs' => [
                ['name' => 'Baby Foods', 'curated' => 9, 'curated_slug' => 'baby-foods'],
                ['name' => 'Diapers & Wipes'],
            ]],
            ['name' => 'Household Essentials', 'slug' => 'household-essentials', 'subs' => [
                ['name' => 'Disposables', 'tab' => 'daily_essentials'],
                ['name' => 'Battery & Electicals', 'tab' => 'daily_essentials'],
                ['name' => 'Pooja Utilities', 'tab' => 'explore_new'],
            ]],
            ['name' => 'Cleaning Needs', 'slug' => 'cleaning-needs', 'subs' => [
                ['name' => 'Fabric Care', 'tab' => 'daily_essentials'],
                ['name' => 'Dishwash & Cleaners'],
                ['name' => 'Repellents & Fresheners'],
            ]],
            ['name' => 'Feminine Care', 'slug' => 'feminine-care', 'subs' => [
                ['name' => 'Sanitary Care'],
                ['name' => 'Intimate Hygiene'],
            ]],
            ['name' => 'Health Care', 'slug' => 'health-care', 'subs' => [
                ['name' => 'Antiseptics & First Aid'],
                ['name' => 'Vitamins & Supplements'],
            ]],
            ['name' => 'Personal Care', 'slug' => 'personal-care', 'subs' => [
                ['name' => 'Hair Oil & Colour'],
                ['name' => 'Hair Care', 'tab' => 'daily_essentials'],
                ['name' => 'Hand Wash & Sanitizers'],
                ['name' => 'Body Lotion'],
                ['name' => 'Perfumes / Deos'],
            ]],
            ['name' => 'Stationaries', 'slug' => 'stationaries', 'subs' => [
                ['name' => 'Pens & Notebooks'],
                ['name' => 'Art & Craft'],
            ]],
            ['name' => 'Skin Care', 'slug' => 'skin-care', 'subs' => [
                ['name' => 'Skin Care', 'tab' => 'daily_essentials'],
                ['name' => 'Face Wash & Serums'],
            ]],
            ['name' => 'Oral Care', 'slug' => 'oral-care', 'subs' => [
                ['name' => 'Oral Care', 'curated' => 10, 'curated_slug' => 'oral-care-curated'],
                ['name' => 'Toothpaste'],
                ['name' => 'Toothbrushes & Mouthwash'],
            ]],
            ['name' => "Men's Grooming", 'slug' => 'mens-grooming', 'subs' => [
                ['name' => 'Men Grooming', 'tab' => 'explore_new'],
                ['name' => 'Shaving & Beard Care'],
            ]],
            ['name' => 'Creams & Lotions', 'slug' => 'creams-lotions', 'subs' => [
                ['name' => 'Moisturizers'],
                ['name' => 'Sunscreen & Fairness'],
            ]],
            ['name' => 'Crockeries', 'slug' => 'crockeries', 'subs' => [
                ['name' => 'Containers & Bottles'],
                ['name' => 'Plates & Bowls'],
            ]],
        ];

        $map = [];
        foreach ($topCategories as $index => $catData) {
            $parentImg = $realCatImages[$catData['slug']] ?? '/images/categories/cat_fruits_veg.jpg';
            $parent = Category::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'parent_id' => null,
                    'name' => $catData['name'],
                    'image' => $parentImg,
                    'is_featured' => true,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
            $map[$catData['slug']] = $parent;

            foreach ($catData['subs'] as $subIdx => $subData) {
                $subName = $subData['sub_label'] ?? $subData['name'];
                $subSlug = $subData['curated_slug'] ?? Str::slug($catData['slug'].'-'.$subName);
                $subImg = isset($subData['curated_slug'], $realCurated[$subData['curated_slug']])
                    ? $realCurated[$subData['curated_slug']]['image']
                    : $parentImg;

                $sub = Category::updateOrCreate(
                    ['slug' => $subSlug],
                    [
                        'parent_id' => $parent->id,
                        'name' => $subName,
                        'image' => $subImg,
                        'is_curated' => isset($subData['curated']),
                        'curated_sort' => $subData['curated'] ?? 0,
                        'homepage_tab_group' => $subData['tab'] ?? null,
                        'is_featured' => false,
                        'sort_order' => $subIdx + 1,
                        'is_active' => true,
                    ]
                );
                $map[$subSlug] = $sub;
                $map[Str::slug($subName)] = $sub;
            }
        }

        return $map;
    }

    private function seedBrands(array $realData): array
    {
        $map = [];
        $realBrands = $realData['brands'] ?? [];
        foreach ($realBrands as $idx => $b) {
            $slug = Str::slug($b['name']);
            $brand = Brand::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $b['name'],
                    'logo' => $b['image'],
                    'is_featured' => true,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]
            );
            $map[$slug] = $brand;
        }

        $extraBrands = ['WOW Skin Science', 'Amul', 'Milky Mist', 'Cadbury', 'Nestle', 'Horlicks', 'Boost', 'Kelloggs', 'Saffola', 'Brooke Bond', 'Levista', 'AVT', 'Loreal', 'Eveready', 'Safa Fresh'];
        foreach ($extraBrands as $idx => $bName) {
            $slug = Str::slug($bName);
            if (! isset($map[$slug])) {
                $map[$slug] = Brand::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $bName,
                        'logo' => '/images/store/safa_logo.jpg',
                        'is_featured' => false,
                        'sort_order' => 50 + $idx,
                        'is_active' => true,
                    ]
                );
            }
        }

        return $map;
    }

    private function seedProducts(array $realData, array $cats, array $brands): array
    {
        $disclaimer = 'Every effort is made to maintain accuracy of all information. However, actual product packaging and materials may contain more and/or different information. It is recommended not to solely rely on the information presented.';

        $savedProducts = [];
        $realProducts = $realData['products'] ?? [];

        // Ensure WOW Onion Hairfall Hair Oil (for Personal Care link) is also seeded with its real photo
        array_unshift($realProducts, [
            'name' => 'wow onion hairfall hair oil',
            'slug' => 'wow-onion-hairfall-hair-oil',
            'cat' => 'personal-care',
            'sub' => 'hair-oil-colour',
            'brand' => 'wow-skin-science',
            'variant' => '100 ml',
            'mrp' => 299,
            'price' => 266.05,
            'image' => '/images/products/wow_onion_oil.jpg',
            'extra_variants' => [
                ['label' => '200 ml', 'mrp' => 599, 'price' => 499.00],
            ],
        ]);

        // Clear old synthetic SVG products cleanly on reseed
        ProductVariant::query()->delete();
        Product::query()->delete();

        $usedSlugs = [];
        foreach ($realProducts as $idx => $item) {
            // Skip the 2 products whose external CDN returned 403
            if (str_contains((string) ($item['image'] ?? ''), 'product-placeholder.svg')) {
                continue;
            }

            $cat = $cats[$item['cat']] ?? reset($cats);
            $sub = isset($item['sub'], $cats[$item['sub']]) ? $cats[$item['sub']] : null;
            $brand = isset($item['brand'], $brands[$item['brand']]) ? $brands[$item['brand']] : null;

            $baseSlug = $item['slug'] ?? Str::slug($item['name']);
            if ($baseSlug === '') {
                $baseSlug = 'product-'.$idx;
            }
            $slug = $baseSlug;
            if (isset($usedSlugs[$slug])) {
                $slug = $baseSlug.'-'.$idx;
            }
            $usedSlugs[$slug] = true;

            $mrp = max(1, (float) ($item['mrp'] ?? 0));
            $price = max(1, (float) ($item['price'] ?? $mrp));

            $product = Product::create([
                'category_id' => $cat->id,
                'subcategory_id' => $sub?->id,
                'brand_id' => $brand?->id,
                'name' => $item['name'],
                'slug' => $slug,
                'description' => $item['name'].' — Fresh quality assured. Carefully sourced and packed for everyday family needs.',
                'disclaimer' => $disclaimer,
                'thumbnail' => $item['image'],
                'gallery' => [$item['image'], $item['image'], $item['image']],
                'is_deal' => $mrp > $price && (($mrp - $price) / $mrp) >= 0.15,
                'is_new_arrival' => $idx < 24,
                'is_featured' => $idx < 16,
                'home_section' => $item['section'] ?? null,
                'is_active' => true,
                'sort_order' => $idx + 1,
            ]);

            // Special exact multi-variants for Veg Tomato Country (pid/3137805) and WOW Onion Oil
            if ($slug === 'veg-tomato-country') {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'label' => '500 gm',
                    'sku' => 'TOMATO-500GM',
                    'mrp' => 25,
                    'selling_price' => 12.5,
                    'stock' => 100,
                    'is_default' => false,
                    'sort_order' => 1,
                ]);
                ProductVariant::create([
                    'product_id' => $product->id,
                    'label' => '1 Kg',
                    'sku' => 'TOMATO-1KG',
                    'mrp' => 50,
                    'selling_price' => 25,
                    'stock' => 100,
                    'is_default' => true,
                    'sort_order' => 2,
                ]);
            } else {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'label' => $item['variant'] ?: '1 Pack',
                    'sku' => strtoupper(Str::limit($slug, 10, '')).'-1',
                    'mrp' => $mrp,
                    'selling_price' => $price,
                    'stock' => 100,
                    'is_default' => true,
                    'sort_order' => 1,
                ]);
                foreach ($item['extra_variants'] ?? [] as $vIdx => $ev) {
                    ProductVariant::create([
                        'product_id' => $product->id,
                        'label' => $ev['label'],
                        'sku' => strtoupper(Str::limit($slug, 10, '')).'-'.($vIdx + 2),
                        'mrp' => $ev['mrp'],
                        'selling_price' => $ev['price'],
                        'stock' => 100,
                        'is_default' => false,
                        'sort_order' => $vIdx + 2,
                    ]);
                }
            }

            $savedProducts[] = $product->load('variants');
        }

        return $savedProducts;
    }

    private function seedBanners(array $realData): void
    {
        Banner::query()->delete();
        $all = $realData['banners'] ?? [];

        // Ensure 5 distinct category Hero Banners for the top smooth slider
        $heroLinks = [
            ['title' => 'Fruits & Vegetables — Fresh Daily', 'link' => '/cat/-fruits-vegetables/catid/82412'],
            ['title' => 'Exotic Seasonal Fruits & Vegetables', 'link' => '/cat/-fruits-vegetables/catid/82412'],
            ['title' => 'Dry Fruits & Daily Wellness', 'link' => '/cat/snacks-namkeens'],
            ['title' => 'Cleaning & Household Essentials', 'link' => '/cat/cleaning-needs'],
            ['title' => 'Baby Care & Gentle Essentials', 'link' => '/cat/baby-care'],
        ];

        foreach (array_slice($all, 0, 5) as $idx => $b) {
            Banner::create([
                'title' => $heroLinks[$idx]['title'] ?? $b['title'],
                'subtitle' => '',
                'image' => $b['image'],
                'link_url' => $heroLinks[$idx]['link'] ?? ($b['link'] ?? '/deals'),
                'button_text' => 'Shop Now',
                'placement' => 'hero',
                'sort_order' => $idx + 1,
                'is_active' => true,
            ]);
        }

        // Also seed the 5 section Promo Banners between homepage sections
        foreach ($all as $idx => $b) {
            if ($b['placement'] === 'hero') {
                continue;
            }
            Banner::create([
                'title' => $b['title'],
                'subtitle' => '',
                'image' => $b['image'],
                'link_url' => $b['link'] ?? '/deals',
                'button_text' => 'Shop Now',
                'placement' => $b['placement'],
                'sort_order' => $idx + 1,
                'is_active' => true,
            ]);
        }
    }

    private function seedHomeSections(array $categories): void
    {
        HomeSection::whereIn('key', ['explore_new', 'brands'])->delete();

        $sections = [
            ['key' => 'curated', 'title' => 'Curated For You', 'section_type' => 'curated', 'sort_order' => 1, 'show_all_url' => '/collection'],
            ['key' => 'shop_by_category', 'title' => 'Shop By Category', 'section_type' => 'categories_grid', 'sort_order' => 2, 'show_all_url' => null],
            ['key' => 'quench_thirst', 'title' => 'Quench Your Thirst', 'section_type' => 'product_carousel', 'sort_order' => 3, 'show_all_url' => '/cat/beverages/catid/'.($categories['beverages']->id ?? 4)],
            ['key' => 'daily_essentials', 'title' => 'Your Daily Essentials', 'section_type' => 'tabbed_products', 'sort_order' => 4, 'show_all_url' => '/deals'],
            ['key' => 'dairy_delights', 'title' => 'Dairy Delights For You', 'section_type' => 'product_carousel', 'sort_order' => 5, 'show_all_url' => '/cat/chilled-dairy-foods/catid/'.($categories['chilled-dairy-foods']->id ?? 5)],
        ];

        foreach ($sections as $s) {
            HomeSection::updateOrCreate(['key' => $s['key']], $s + ['is_active' => true]);
        }
    }

    private function seedDemoCustomerAndOrders(array $products): void
    {
        $customer = User::updateOrCreate(
            ['phone' => '8421150928'],
            [
                'name' => 'Safa Demo Customer',
                'address' => 'Begpur, Kalna, Purba Burdwan, West Bengal',
                'pincode' => '713409',
                'email' => 'customer@safashop.in',
            ]
        );

        if (Order::count() === 0 && count($products) > 0) {
            $firstProduct = $products[0];
            $firstVariant = $firstProduct->variants->first();

            $order = Order::create([
                'order_number' => 'SS-20261219-1001',
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'delivery_address' => $customer->address,
                'delivery_pincode' => '713409',
                'delivery_area' => 'Begpur, Kalna, Purba Burdwan, West Bengal',
                'delivery_type' => 'delivery',
                'mrp_total' => $firstVariant->mrp,
                'subtotal' => $firstVariant->selling_price,
                'discount_total' => $firstVariant->savings_amount,
                'delivery_fee' => 0,
                'total_amount' => $firstVariant->selling_price,
                'payment_method' => 'cod',
                'payment_status' => 'pending',
                'order_status' => 'pending',
                'is_seen_by_admin' => false,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $firstProduct->id,
                'variant_id' => $firstVariant->id,
                'product_name' => $firstProduct->name,
                'variant_label' => $firstVariant->label,
                'product_image' => $firstProduct->thumbnail,
                'mrp' => $firstVariant->mrp,
                'unit_price' => $firstVariant->selling_price,
                'quantity' => 1,
                'line_total' => $firstVariant->selling_price,
            ]);
        }
    }
}
