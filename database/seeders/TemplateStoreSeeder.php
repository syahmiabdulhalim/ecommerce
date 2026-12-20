<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Models\StoreSettings;
use App\Services\ImageStore;
use App\Support\CurrentStore;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class TemplateStoreSeeder extends Seeder
{
    private const SAMPLE_NOTE = 'This is sample content for a demo shop.';

    /** [name, unit, price in GMD, category key, options] */
    private const PRODUCTS = [
        ['Rice', '5kg', 425, 'grains', ['featured' => true]],
        ['Rice', '25kg', 1950, 'grains', []],
        ['Millet', '1kg', 85, 'grains', []],
        ['Couscous', '1kg', 95, 'grains', []],
        ['Maize Flour', '2kg', 120, 'grains', []],
        ['Spaghetti', '500g', 45, 'grains', ['oos' => true]],
        ['Sunflower Oil', null, 140, 'pantry', ['featured' => true, 'variants' => [['1L', 140, 30], ['2L', 260, 20], ['5L', 600, 0]]]],
        ['Tomato Paste', '400g', 55, 'pantry', []],
        ['Seasoning Cubes', '100 pcs', 120, 'pantry', []],
        ['Salt', '1kg', 25, 'pantry', []],
        ['Sugar', '1kg', 60, 'pantry', ['sale' => 50, 'featured' => true]],
        ['Onions', '1kg', 50, 'produce', []],
        ['Potatoes', '1kg', 60, 'produce', []],
        ['Tomatoes', '1kg', 70, 'produce', ['featured' => true]],
        ['Bananas', '1kg', 80, 'fruit', ['featured' => true]],
        ['Oranges', '1kg', 65, 'fruit', []],
        ['Mangoes', '1kg', 90, 'fruit', ['sale' => 70, 'sale_days' => 30, 'featured' => true]],
        ['Fresh Bonga Fish', '1kg', 180, 'meat', ['featured' => true]],
        ['Chicken', '1kg', 220, 'meat', ['featured' => true]],
        ['Beef', '1kg', 320, 'meat', []],
        ['Dried Fish', '500g', 150, 'meat', ['preorder' => true]],
        ['Evaporated Milk', '410g', 48, 'dairy', []],
        ['Powdered Milk', '400g', 210, 'dairy', []],
        ['Eggs Tray', '30 pcs', 280, 'dairy', ['featured' => true]],
        ['Butter', '250g', 95, 'dairy', []],
        ['Bottled Water', '1.5L', 20, 'drinks', []],
        ['Orange Juice', '1L', 85, 'drinks', ['featured' => true]],
        ['Tea Bags', '100 pcs', 130, 'drinks', []],
        ['Instant Coffee', '200g', 190, 'drinks', []],
        ['Laundry Detergent', '1kg', 110, 'home', []],
        ['Dish Soap', '500ml', 60, 'home', []],
        ['Shower Gel', '500ml', 130, 'home', []],
        ['Toilet Paper', '10 rolls', 150, 'home', []],
        ['Bread Loaf', '700g', 35, 'snacks', ['featured' => true]],
        ['Biscuits', '200g', 30, 'snacks', []],
        ['Groundnuts', '500g', 70, 'snacks', []],
    ];

    /** key => [name, parent key, sort] */
    private const CATEGORIES = [
        'grains' => ['Rice & Grains', null],
        'pantry' => ['Cooking Oil & Pantry', null],
        'produce' => ['Fresh Produce', null],
        'fruit' => ['Fresh Fruit', 'produce'],
        'meat' => ['Fish & Meat', null],
        'dairy' => ['Dairy & Eggs', null],
        'drinks' => ['Beverages', null],
        'home' => ['Household & Personal Care', null],
        'snacks' => ['Snacks & Bakery', null],
        'baby' => ['Baby Care', null], // intentionally empty: shows the empty state
    ];

    /** Placeholder ground and ink: the storefront's paper-2 and ink (Grid), so sample pictures read as blanks, not products. */
    private const GROUND = [0xEC, 0xEA, 0xE4];

    private const INK = [0x14, 0x19, 0x2A];

    private int $imageSize = 1200;

    private bool $photos = true;

    /** Tests use small placeholders instead of the photos to keep seeding fast. */
    public function withImageSize(int $px): static
    {
        $this->imageSize = $px;
        $this->photos = false;

        return $this;
    }

    /** The licensed sample photo for a product (by its PRODUCTS index) or a category key; credits in images/CREDITS.json. */
    public static function photoPath(string $kind, string $key): ?string
    {
        $path = __DIR__."/images/$kind/$key.webp";

        return is_file($path) ? $path : null;
    }

    /** Photo key of the product at PRODUCTS[$i]: its slugged base name, the unit too where two share a name (Rice). */
    public static function productPhotoKey(int $i): string
    {
        [$base, $unit] = self::PRODUCTS[$i];

        return Str::slug(count(array_filter(self::PRODUCTS, fn ($p) => $p[0] === $base)) > 1 ? "$base $unit" : $base);
    }

    /** @return array<string, string> category name => key */
    public static function categoryKeys(): array
    {
        return array_combine(array_column(self::CATEGORIES, 0), array_keys(self::CATEGORIES));
    }

    /** Stores a photo through ImageStore (the owner-upload path) under a fixed name, so re-running overwrites. */
    public static function storePhoto(Store $store, string $kind, string $key): ?array
    {
        $path = self::photoPath($kind, $key);

        return $path ? app(ImageStore::class)->storeProductImage(new UploadedFile($path, "$key.webp", 'image/webp', null, true), $store, "template/$kind", "photo-$key") : null;
    }

    public function run(): void
    {
        $current = app(CurrentStore::class);
        $previous = $current->has() ? $current->get() : null;

        // Idempotent: an existing template is deleted (DB cascade removes its rows) and recreated.
        if ($old = Store::where('ref_code', config('store.demo.template_ref'))->first()) {
            // shortcut: old template image files are left on disk (live clones reference them); orphans accepted.
            $old->delete();
        }

        try {
            $store = Store::create(['name' => 'Sample Shop', 'ref_code' => config('store.demo.template_ref'), 'is_template' => true]);
            $current->set($store);
            $this->settings($store);
            $this->catalog($store);
            $this->zones();
            $this->pages();
        } finally {
            $previous ? $current->set($previous) : $current->clear();
        }
    }

    private function settings(Store $store): void
    {
        $account = fn ($key, $label, $holder, $number, $note) => [
            'key' => $key, 'label' => $label, 'holder_name' => $holder, 'account_number' => $number, 'instructions' => $note, 'enabled' => true,
        ];
        $holder = 'Sample Shop Ltd (EXAMPLE)';
        $number = '+220 000 0000 (EXAMPLE)';

        StoreSettings::create([
            'store_id' => $store->id,
            'business_name' => 'Sample Shop',
            'tagline' => 'Sample groceries delivered in the Greater Banjul area',
            'address' => 'Sample Street, Serrekunda (EXAMPLE)',
            'opening_hours' => "Mon-Sat 8:00-20:00\nSun 10:00-16:00 (EXAMPLE)",
            'phone' => '+2200000000',
            'whatsapp_number' => null,
            'currency_code' => 'GMD',
            'currency_format' => '{code} {amount}',
            'currency_symbol' => 'D',
            'currency_display_decimals' => 0,
            'locale' => 'en',
            'timezone' => 'Africa/Banjul',
            'phone_country_code' => '220',
            'min_order_minor' => 100000,
            'free_delivery_threshold_minor' => 500000,
            'checkout_modes' => ['whatsapp'],
            'payment_methods' => [
                $account('cod', 'Cash on delivery', null, null, 'Pay the rider when your order arrives.'),
                $account('wave', 'Wave', $holder, $number, 'Send the total, then add the transaction reference.'),
                $account('afrimoney', 'Afrimoney', $holder, $number, 'Send the total, then add the transaction reference.'),
                $account('qmoney', 'QMoney', $holder, $number, 'Send the total, then add the transaction reference.'),
                $account('bank', 'Bank transfer', $holder, $number, 'Use your order number as the payment reference.'),
            ],
            'theme' => ['primary' => '#2E7D32', 'accent' => '#C66B1B', 'background' => '#FFFFFF'],
            'hero_text' => 'Fresh groceries, sample prices (demo)',
        ]);
    }

    private function catalog(Store $store): void
    {
        $ids = [];
        foreach (self::CATEGORIES as $key => [$name, $parent]) {
            $ids[$key] = Category::create([
                'name' => $name, 'parent_id' => $parent ? $ids[$parent] : null, 'sort' => count($ids),
                'description' => $name.' (sample category)',
                'image_path' => $this->photos ? self::storePhoto($store, 'categories', $key)['lg'] ?? null : null,
            ])->id;
        }

        $images = app(ImageStore::class);
        foreach (self::PRODUCTS as $i => [$base, $unit, $price, $cat, $o]) {
            $name = trim("$base $unit").' (Sample)';
            $measure = $unit && preg_match('/^([\d.]+)(kg|g|L|ml)$/', $unit, $m) ? $m : null;
            $p = Product::create([
                'name' => $name,
                'short_description' => self::SAMPLE_NOTE,
                'description' => self::SAMPLE_NOTE.' Prices and stock are examples only.',
                'sku' => 'SMP-'.str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'unit_label' => $unit,
                'unit_quantity' => $measure ? (float) $measure[1] : null,
                'unit_measure' => $measure ? $measure[2] : null,
                'weight_grams' => $measure ? (int) ($measure[1] * (in_array($measure[2], ['kg', 'L']) ? 1000 : 1)) : 500,
                'price_minor' => $price * 100,
                'sale_price_minor' => isset($o['sale']) ? $o['sale'] * 100 : null,
                'sale_ends_at' => isset($o['sale_days']) ? now()->addDays($o['sale_days']) : null,
                'status' => 'active',
                'is_featured' => $o['featured'] ?? false,
                'allow_preorder' => $o['preorder'] ?? false,
                'preorder_note' => isset($o['preorder']) ? 'Ships 3 days after you order (sample).' : null,
                'sort' => $i,
            ]);
            $p->syncCategories([$ids[$cat]]);

            $variants = $o['variants'] ?? [['Default', null, ($o['oos'] ?? false) || ($o['preorder'] ?? false) ? 0 : 40]];
            foreach ($variants as $n => [$vName, $vPrice, $stock]) {
                ProductVariant::create([
                    'product_id' => $p->id, 'name' => $vName, 'sku' => $p->sku.'-'.($n + 1),
                    'price_minor' => $vPrice ? $vPrice * 100 : null, 'stock' => $stock, 'sort' => $n,
                ]);
            }

            $paths = ($this->photos ? self::storePhoto($store, 'products', self::productPhotoKey($i)) : null)
                ?? $images->storeProductImage($this->placeholder($name, $i), $store, 'template/products');
            ProductImage::create([
                'product_id' => $p->id, 'path_sm' => $paths['sm'], 'path_md' => $paths['md'], 'path_lg' => $paths['lg'],
                'alt' => $name, 'is_primary' => true,
            ]);
        }
    }

    /** Paper ground + product name in ink, 1200x1200 PNG (text is drawn small then scaled up). */
    private function placeholder(string $text, int $i): UploadedFile
    {
        $small = imagecreatetruecolor(240, 240);
        imagefill($small, 0, 0, imagecolorallocate($small, ...self::GROUND));
        $ink = imagecolorallocate($small, ...self::INK);
        foreach (explode("\n", wordwrap($text, 22, "\n", true)) as $n => $line) {
            imagestring($small, 5, (int) ((240 - strlen($line) * 9) / 2), 90 + $n * 18, $line, $ink);
        }
        $big = imagecreatetruecolor($this->imageSize, $this->imageSize);
        imagecopyresized($big, $small, 0, 0, 0, 0, $this->imageSize, $this->imageSize, 240, 240);
        $path = tempnam(sys_get_temp_dir(), 'ph');
        imagepng($big, $path);

        return new UploadedFile($path, 'placeholder.png', 'image/png', null, true);
    }

    private function zones(): void
    {
        $rows = [
            ['Banjul', 5000, 'Same day (sample)'], ['Serrekunda', 7500, 'Same day (sample)'], ['Bakau', 7500, 'Same day (sample)'],
            ['Kanifing', 6000, 'Same day (sample)'], ['Brikama', 10000, 'Next day (sample)'],
        ];
        foreach ($rows as $n => [$name, $fee, $eta]) {
            ShippingZone::create(['name' => $name, 'type' => 'delivery', 'fee_minor' => $fee, 'eta_text' => $eta, 'cutoff_time' => '15:00', 'sort' => $n]);
        }
        ShippingZone::create([
            'name' => 'Store pickup', 'type' => 'pickup', 'fee_minor' => 0, 'eta_text' => 'Ready in 2 hours (sample)',
            'pickup_address' => 'Sample Street, Serrekunda (EXAMPLE)', 'pickup_hours' => 'Mon-Sat 8:00-20:00 (EXAMPLE)', 'sort' => 5,
        ]);
    }

    private function pages(): void
    {
        $pages = [
            'about' => ['About us', 'Sample Shop is a **demo grocery shop**. Everything here is sample content.'],
            'faq' => ['FAQ', "**Sample content.**\n\n- How do I order? Add items to your cart and send the order on WhatsApp.\n- How do I pay? See the payment methods at checkout."],
            'shipping' => ['Shipping', "**Sample content.**\n\nWe deliver to Banjul, Serrekunda, Bakau, Kanifing and Brikama. Free delivery above the shop's free-delivery amount."],
            'returns' => ['Returns', "**Sample content.**\n\nTell us within 24 hours if an item is damaged or wrong and we will replace it."],
            'payment_safety' => ['Payment safety', "**Sample content.**\n\nOnly pay to the account shown at checkout. The numbers in this demo are examples and not real."],
            'terms' => ['Terms', "**Sample content.**\n\nThese terms are placeholders for the demo shop and have no legal effect."],
            'privacy' => ['Privacy', "**Sample content.**\n\nWe only use your phone number and address to deliver your order. This text is a placeholder."],
            'contact' => ['Contact', "**Sample content.**\n\nPhone: +220 000 0000 (EXAMPLE)\n\nAddress: Sample Street, Serrekunda (EXAMPLE)"],
        ];
        foreach ($pages as $key => [$title, $body]) {
            Page::create(['key' => $key, 'title' => $title, 'body' => $body]);
        }
    }
}
