# Demo Gambia atas Enjin Core — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Bina enjin ecommerce core (Laravel/MySQL/Vue) dan demo Gambia di `ecommerce.syahmilab.my` di mana setiap prospek dapat kedai demo bersih sendiri (storefront + admin) dalam satu database.

**Architecture:** Satu aplikasi Laravel. Setiap model kedai membawa `store_id` dengan global scope; `CurrentStore` diselesaikan oleh middleware sama ada daripada ref code dalam laluan (`STORE_MODE=demo`) atau domain (`STORE_MODE=client`). Storefront ialah Blade server-rendered dengan pulau Vue kecil (troli, varian, checkout); admin ialah Vue melalui Inertia (sesi Laravel, tiada API token). Modul demo (cipta kedai daripada kedai templat, had IP, luput 24 jam, halaman super-admin) hanya aktif bila `STORE_MODE=demo`.

**Tech Stack:** PHP 8.3, Laravel (versi stabil terkini yang menyokong PHP 8.3), MySQL/MariaDB, Vite, Vue 3, Inertia (admin sahaja), `intervention/image` (driver GD), PHPUnit (lalai Laravel).

**Spec:** `docs/superpowers/specs/2026-12-19-demo-gambia-core-design.md`, dengan keperluan penuh `docs/requirements/2026-12-18-full-requirements.md` (dirujuk "Req §N").

## Global Constraints

- Wang disimpan sebagai integer unit terkecil (`*_minor`), tidak pernah float. GMD dan MYR: 100 unit kecil = 1 unit.
- Format harga: GMD → `GMD 1,250` (tiada perpuluhan dipapar); MYR → `RM38.00`. Format datang dari `store_settings`, tidak ditulis keras.
- Harga, stok dan jumlah dikira server sahaja; satu fungsi harga (`Pricing::unitPrice`) dipakai oleh kad, butiran, troli, checkout, mesej WhatsApp.
- Item dan alamat order ialah snapshot; perubahan produk kemudian tidak ubah order lama.
- Setiap jadual milik kedai ada `store_id` dan guna trait `BelongsToStore`. Tiada query manual `where('store_id', …)` di luar trait dan `DemoStoreCloner`.
- Tiada nilai klien ditulis keras dalam kod; semua dari `store_settings` / data.
- Semua teks UI melalui `__()` (fail `lang/en/*.php`); English sahaja fasa ini.
- Telefon disimpan E.164 (`+2207012345`). Email sentiasa pilihan. Tiada medan poskod.
- Storefront: tiada carousel, tiada skrip pihak ketiga; JS storefront ≤ 60 KB gzip (keputusan saya, untuk 3G).
- Kedai demo: banner DEMO pada setiap halaman storefront dan admin; `<meta name="robots" content="noindex">`; nombor bayaran contoh jelas palsu dan berlabel "(EXAMPLE)"; produk/harga berlabel contoh; tiada review/rating rekaan.
- Gambar katalog contoh dijana sendiri (placeholder bertulis nama produk) atau berlesen; tiada gambar pesaing.
- Ujian dijalankan atas database MySQL `ecommerce_test` (bukan SQLite), kerana kunci/kemas kini atomik dan JSON column mesti diuji pada enjin sebenar.

## Review Focus

1. **Prospek teka id/slug kedai lain** (contoh `/s/AAAA/admin/orders/{id order kedai BBBB}`, atau slug produk kedai lain) → 404, bukan data bocor. Diuji dalam Task 2 dan Task 15.
2. **Troli lama dalam localStorage** mengandungi varian yang sudah diarkib/habis stok atau harga yang owner ubah → quote tandakan item tidak tersedia / harga berubah, dan checkout tidak boleh dihantar sehingga pembeli nampak harga baharu. Diuji dalam Task 9.
3. **Nombor telefon ditaip cara tempatan** (`7012345`, `701 2345`, `+220 701-2345`, `00220…`) → dinormalkan ke `+2207012345`; nombor terlalu pendek/panjang beri ralat ikut medan. Diuji dalam Task 10.
4. **Checkout ditekan dua kali / halaman di-refresh selepas hantar** → satu order sahaja. Diuji dalam Task 10.
5. **Kedai demo luput semasa prospek sedang guna** (troli penuh atau admin terbuka) → halaman "demo ini sudah tamat" dengan butang mula baharu, bukan ralat 500; fail gambar yang dimuat naik prospek ikut dipadam. Diuji dalam Task 7.

---

## File Structure

```
app/
  Models/Concerns/BelongsToStore.php      global scope + isi store_id
  Models/{Store,StoreSettings,User,Category,Product,ProductVariant,ProductImage,
          InventoryMovement,ShippingZone,Order,OrderItem,Payment,Page,AuditLog}.php
  Support/CurrentStore.php                kedai semasa (singleton)
  Support/Money.php                       format wang
  Support/Phone.php                       normalkan telefon
  Services/Pricing.php                    satu sumber harga
  Services/ShippingQuoter.php
  Services/CartQuoter.php                 + CartQuote, CartQuoteLine (DTO)
  Services/OrderPlacer.php
  Services/OrderWorkflow.php              sahkan/status/batal + stok
  Services/WhatsApp.php                   mesej + pautan wa.me
  Services/ImageStore.php                 resize/simpan/padam gambar
  Services/PublishChecklist.php
  Demo/DemoStoreCloner.php
  Demo/Http/{DemoLandingController,DemoStartController,PlatformController}.php
  Demo/Console/PruneDemoStores.php
  Http/Middleware/{ResolveStore,TouchDemoActivity}.php
  Http/Controllers/Store/*                storefront Blade
  Http/Controllers/Admin/*                admin Inertia
  Policies / Gate di AuthServiceProvider  peranan
config/store.php
routes/{web.php,store.php,admin.php,demo.php}
resources/views/store/**                  Blade storefront
resources/js/store/*.js|vue               pulau Vue storefront
resources/js/admin/**                     halaman Inertia
database/seeders/TemplateStoreSeeder.php  kedai templat Gambia
lang/en/{store,admin,checkout,pages}.php
tests/Feature/**, tests/Unit/**
```

---

### Task 1: Scaffold projek dan persekitaran ujian

**Files:**
- Create: projek Laravel di root repo (simpan `docs/`), `config/store.php`, `.env.example`, `phpunit.xml` (DB ujian)
- Test: `tests/Feature/SmokeTest.php`

**Interfaces:**
- Produces: `config('store.mode')` = `'demo'|'client'` (env `STORE_MODE`, lalai `client`); `config('store.demo.ttl_hours')` = 24; `config('store.demo.create_limit_per_ip_per_hour')` = 5; `config('store.demo.template_ref')` = `'TEMPLATE'`.

- [ ] **Step 1:** `composer create-project laravel/laravel` ke folder sementara, pindahkan ke root repo tanpa menimpa `docs/`. Pasang `inertiajs/inertia-laravel`, `intervention/image`; npm `vue`, `@vitejs/plugin-vue`, `@inertiajs/vue3`. Vite ada dua entry: `resources/js/store/main.js` (storefront) dan `resources/js/admin/app.js` (admin).
- [ ] **Step 2:** Cipta DB `ecommerce` dan `ecommerce_test` dalam MariaDB tempatan; `phpunit.xml` set `DB_CONNECTION=mysql`, `DB_DATABASE=ecommerce_test`. `QUEUE_CONNECTION=sync` dalam `.env.example`.
- [ ] **Step 3: Tulis ujian asap**

```php
public function test_app_boots_and_config_has_store_defaults(): void
{
    $this->assertSame('client', config('store.mode'));
    $this->assertSame(24, config('store.demo.ttl_hours'));
    $this->get('/up')->assertOk();
}
```

- [ ] **Step 4:** Run `php artisan test` → PASS. Run `npm run build` → berjaya.
- [ ] **Step 5:** Commit `chore: scaffold Laravel, Vue, Inertia and test DB`.

---

### Task 2: Kedai, settings, CurrentStore dan pengasingan data

**Files:**
- Create: migrasi `stores`, `store_settings`; `app/Models/Store.php`, `StoreSettings.php`, `Support/CurrentStore.php`, `Models/Concerns/BelongsToStore.php`, `Support/Money.php`
- Test: `tests/Feature/StoreIsolationTest.php`, `tests/Unit/MoneyTest.php`

**Interfaces:**
- Produces:
  - `stores`: `id, name, ref_code (char 8, unique, null untuk klien), domain (nullable unique), is_template bool, is_demo bool, prospect_tag nullable, status enum(active,expired), last_activity_at nullable, timestamps`.
  - `store_settings` (1:1, `store_id` unique): `business_name, tagline, logo_path, address, plus_code, opening_hours (text), email, phone, whatsapp_number (E.164, nullable), currency_code, currency_format (contoh '{code} {amount}' atau '{symbol}{amount}'), currency_symbol, currency_display_decimals tinyint, locale, timezone, phone_country_code ('220'), min_order_minor int null, free_delivery_threshold_minor int null, checkout_modes json (['whatsapp']), payment_methods json (senarai {key,label,holder_name,account_number,instructions,enabled}), theme json ({primary,accent,background}), hero_text, tax_rate_bp int default 0, prices_include_tax bool`.
  - `Store::settings(): HasOne`, `Store::isExpired(): bool` (demo && `last_activity_at < now - ttl`).
  - `CurrentStore` singleton: `set(Store $s): void`, `get(): Store` (throw jika tiada), `id(): int`, `has(): bool`.
  - Trait `BelongsToStore`: global scope `where store_id = CurrentStore::id()` bila `has()`; event `creating` isi `store_id`; `store(): BelongsTo`.
  - `Money::format(int $minor, StoreSettings $s): string`.

- [ ] **Step 1: Tulis ujian gagal**

```php
// MoneyTest
public function test_formats_gmd_without_decimals(): void
{ $this->assertSame('GMD 1,250', Money::format(125000, $this->gmdSettings())); }
public function test_formats_myr_with_symbol_and_two_decimals(): void
{ $this->assertSame('RM38.00', Money::format(3800, $this->myrSettings())); }

// StoreIsolationTest — guna model Category (migrasinya dicipta dalam task ini)
public function test_scope_hides_other_store_rows(): void
{
    [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
    app(CurrentStore::class)->set($a); Category::factory()->create(['name' => 'A-cat']);
    app(CurrentStore::class)->set($b); Category::factory()->create(['name' => 'B-cat']);
    $this->assertSame(['B-cat'], Category::pluck('name')->all());
    $this->assertNull(Category::where('name', 'A-cat')->first());
}
public function test_creating_sets_store_id_from_current_store(): void { /* store_id == $b->id */ }
```

Keputusan: jadual `categories` dan modelnya dicipta dalam task ini (lajur penuh Task 3) supaya ujian pengasingan guna model sebenar.

- [ ] **Step 2:** Run `php artisan test --filter='Money|StoreIsolation'` → FAIL (kelas tiada).
- [ ] **Step 3:** Laksana migrasi, model, `CurrentStore`, trait, `Money` (pemisah ribu `,`, bundar ke `currency_display_decimals`).
- [ ] **Step 4:** Run semula → PASS.
- [ ] **Step 5:** Commit `feat: stores, settings, store scoping and money format`.

---

### Task 3: Katalog — kategori, produk, varian, gambar, harga satu sumber

**Files:**
- Create: migrasi `products`, `product_variants`, `product_images`, `category_product`, `inventory_movements`; lengkapkan `categories`; model berkaitan; `Services/Pricing.php`; `Rules/SalePriceBelowRegular.php`
- Test: `tests/Unit/PricingTest.php`, `tests/Feature/CatalogModelTest.php`

**Interfaces:**
- Produces:
  - `categories`: `store_id, parent_id null, name, slug (unique per store), description, image_path, sort, is_active`.
  - `products`: `store_id, name, slug (unique per store), short_description, description, sku (dalaman), unit_label null ('5kg'), unit_quantity decimal null + unit_measure ('kg','L') null untuk harga unit, weight_grams int, price_minor, sale_price_minor null, sale_starts_at null, sale_ends_at null, status enum(active,draft,archived), is_featured, allow_preorder bool, preorder_note null, sort`. Pivot `category_product`.
  - `product_variants`: `store_id, product_id, name ('Default' untuk produk tanpa varian), sku, price_minor null (null = ikut produk), stock int unsigned, low_stock_threshold int default 5, sort`. **Setiap produk ada ≥1 varian; stok hanya pada varian.**
  - `product_images`: `store_id, product_id, path_sm, path_md, path_lg, alt, sort, is_primary`.
  - `inventory_movements`: `store_id, variant_id, change int, reason enum(order_confirmed,order_cancelled,manual), order_id null, user_id null`.
  - `Pricing::regularPrice(ProductVariant $v): int`, `Pricing::unitPrice(ProductVariant $v, ?CarbonInterface $at = null): int`, `Pricing::isOnSale(ProductVariant $v, ?CarbonInterface $at = null): bool`, `Pricing::discountPercent(ProductVariant $v): ?int`, `Pricing::unitPriceText(ProductVariant $v, StoreSettings $s): ?string` (contoh `GMD 180 / kg`).
  - `ProductVariant::isAvailable(): bool` (stok > 0 atau produk `allow_preorder`).

- [ ] **Step 1: Tulis ujian gagal**

```php
public function test_sale_applies_only_inside_window_and_when_lower(): void
{
    $v = $this->variant(price: 100000, sale: 80000, starts: '-1 day', ends: '+1 day');
    $this->assertSame(80000, Pricing::unitPrice($v));
    $this->assertSame(100000, Pricing::unitPrice($v, now()->addDays(2)));   // tamat → kembali asal
}
public function test_sale_not_lower_than_regular_is_ignored(): void
{ $v = $this->variant(price: 100000, sale: 120000); $this->assertSame(100000, Pricing::unitPrice($v)); $this->assertFalse(Pricing::isOnSale($v)); }
public function test_variant_price_overrides_product_price(): void { /* variant price_minor 50000 → 50000 */ }
public function test_discount_percent_from_real_prices(): void { /* 100000→75000 = 25 */ }
public function test_unit_price_text(): void { /* 5kg, 90000 → 'GMD 180 / kg' */ }
public function test_rule_rejects_sale_price_equal_or_higher(): void
{ $this->assertTrue(Validator::make(['price_minor'=>1000,'sale_price_minor'=>1000], ['sale_price_minor'=>[new SalePriceBelowRegular]])->fails()); }
```

- [ ] **Step 2:** Run `php artisan test --filter='Pricing|CatalogModel'` → FAIL.
- [ ] **Step 3:** Laksana migrasi, model (semua guna `BelongsToStore`), `Pricing`, rule. Slug dijana dari nama, unik per kedai.
- [ ] **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: catalog models and single-source pricing`.

---

### Task 4: Gambar — muat naik, resize, padam

**Files:**
- Create: `app/Services/ImageStore.php`
- Test: `tests/Feature/ImageStoreTest.php`

**Interfaces:**
- Produces: `ImageStore::storeProductImage(UploadedFile $f, Store $s): array{sm:string,md:string,lg:string}` — simpan WebP lebar 320/640/1200 (tidak membesarkan gambar kecil) di disk `public` bawah `stores/{store_id}/products/`; `ImageStore::deleteStoreFiles(Store $s): void` padam keseluruhan folder `stores/{store_id}`. Terima `jpeg,png,webp` ≤ 5 MB sahaja.

- [ ] **Step 1: Ujian:** `test_stores_three_webp_sizes` (`Storage::fake('public')`, `UploadedFile::fake()->image('a.jpg', 2000, 1500)`, assert 3 fail wujud, lebar `lg` = 1200); `test_rejects_non_image_and_oversize` (pdf → `ValidationException`; 6 MB → `ValidationException`); `test_delete_store_files_removes_folder`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Laksana dengan Intervention Image driver GD. Diproses semasa permintaan (design: tiada queue wajib).
- [ ] **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: product image processing`.

---

### Task 5: Zon penghantaran dan sebut harga penghantaran

**Files:**
- Create: migrasi `shipping_zones`; `Models/ShippingZone.php`; `Services/ShippingQuoter.php`
- Test: `tests/Unit/ShippingQuoterTest.php`

**Interfaces:**
- Produces:
  - `shipping_zones`: `store_id, name ('Serrekunda'), type enum(delivery,pickup), fee_minor, per_kg_minor null, eta_text ('Same day'), cutoff_time time null, pickup_address null, pickup_hours null, notes null, is_active, sort`. (Keputusan: satu jadual, tiada `shipping_rates` berasingan.)
  - `ShippingQuoter::quote(ShippingZone $z, int $subtotalMinor, int $weightGrams, StoreSettings $s): ShippingQuote` → readonly `{int feeMinor, bool isFree, string etaText, ?string cutoffTime}`.
  - Peraturan: pickup → 0; `subtotal >= free_delivery_threshold_minor` → 0, `isFree=true`; selain itu `fee_minor + ceil(weight_kg) * per_kg_minor` (bila `per_kg_minor` ada).

- [ ] **Step 1: Ujian:** `test_flat_fee`, `test_free_above_threshold`, `test_threshold_null_never_free`, `test_per_kg_rounds_up` (2.1 kg, asas 10000, per kg 2000 → 16000), `test_pickup_is_free`. Hanya zon aktif dipulangkan oleh `ShippingZone::active()` (`test_inactive_zone_not_listed`).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: shipping zones and quoting`.

---

### Task 6: Kedai templat Gambia dan pengklon kedai demo

**Files:**
- Create: `database/seeders/TemplateStoreSeeder.php`, `app/Demo/DemoStoreCloner.php`, migrasi `pages` + `Models/Page.php` (diperlukan untuk seed kandungan trust)
- Test: `tests/Feature/DemoStoreClonerTest.php`

**Interfaces:**
- Consumes: semua model Task 2–5.
- Produces:
  - `pages`: `store_id, key enum(about,faq,shipping,returns,payment_safety,terms,privacy,contact), title, body (markdown), updated_at`.
  - Seeder mencipta kedai `ref_code='TEMPLATE'`, `is_template=true`, settings GMD (`currency_format '{code} {amount}'`, `currency_display_decimals 0`, `phone_country_code '220'`, `timezone 'Africa/Banjul'`, `whatsapp_number null`, `min_order_minor 100000` (GMD 1,000), `free_delivery_threshold_minor 500000`), ≥8 kategori Req §8 (sekurang-kurangnya satu kategori kosong untuk tunjuk empty state), ~30 produk berlabel "(Sample)" dengan saiz unit dalam nama, sekurang-kurangnya: satu produk bervarian (3 varian, satu habis stok), satu habis stok, dua on-sale sah, satu pre-order; zon: Banjul, Serrekunda, Bakau, Kanifing, Brikama + satu pickup; kaedah bayaran COD, Wave, Afrimoney, QMoney, bank dengan pemegang "Sample Shop Ltd (EXAMPLE)" dan nombor `+220 000 0000 (EXAMPLE)`; 8 halaman `pages` lengkap dengan teks contoh berlabel.
  - `DemoStoreCloner::clone(Store $template, ?string $prospectTag): array{store: Store, owner: User, password: string}` — dalam satu transaksi DB: cipta kedai baharu (`is_demo=true`, `ref_code` 8 aksara dari abjad `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`, `last_activity_at=now()`), salin settings, kategori (petakan `parent_id`), produk, pivot, varian, imej (rujuk fail templat yang sama, tidak disalin), zon, halaman; cipta User owner (Task 13 cipta `users.store_id`/`role`; dalam task ini tambah lajur `users.store_id` null, `users.role` enum(owner,staff,viewer,platform), email unik per (`store_id`,`email`)). Tiada order disalin. Pengklon memintas global scope dengan `withoutGlobalScope` secara eksplisit.

- [ ] **Step 1: Ujian:** `test_clone_copies_catalog_with_new_ids_and_store` (bilangan produk/varian/kategori sama, semua `store_id` = kedai baharu, `parent_id` menunjuk kategori salinan, bukan templat); `test_clone_creates_owner_with_password`; `test_editing_clone_does_not_touch_template` (ubah harga produk salinan → produk templat tidak berubah); `test_ref_code_unique_and_unambiguous` (regex `^[A-HJ-NP-Z2-9]{8}$`).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS. Run `php artisan db:seed --class=TemplateStoreSeeder` atas DB dev → berjaya.
- [ ] **Step 5:** Commit `feat: Gambia template store and demo cloner`.

---

### Task 7: Modul demo — resolusi kedai, mula demo, luput, prune

**Files:**
- Create: `Http/Middleware/ResolveStore.php`, `Http/Middleware/TouchDemoActivity.php`, `routes/demo.php`, `routes/store.php`, `app/Demo/Http/DemoLandingController.php`, `DemoStartController.php`, `app/Demo/Console/PruneDemoStores.php`, `resources/views/demo/{landing,expired}.blade.php`, `resources/views/store/partials/demo-banner.blade.php`
- Modify: `routes/web.php`, `bootstrap/app.php` (middleware, schedule)
- Test: `tests/Feature/DemoFlowTest.php`

**Interfaces:**
- Produces:
  - `routes/store.php` didaftar sekali: bila `store.mode=demo` dengan prefix `/s/{ref}` dan `URL::defaults(['ref' => …])` dalam `ResolveStore`; bila `client` tanpa prefix, kedai dicari ikut `request()->getHost()` = `stores.domain`. Nama laluan `store.*` (storefront) dan `admin.*` (admin, prefix `/admin` di dalam). Kod lain sentiasa guna `route('store.home')` dsb., tidak bina URL sendiri.
  - `ResolveStore`: cari kedai (templat tidak boleh dibuka melalui laluan → 404), `CurrentStore::set()`, kongsi `$store`/`$settings` ke view. Kedai demo luput → papar `demo.expired` (HTTP 410).
  - `TouchDemoActivity`: kemas kini `last_activity_at` paling kerap sekali setiap 5 minit.
  - `GET /` (demo) landing dengan Open Graph (tajuk, penerangan, gambar), **tidak mencipta kedai**. `POST /demo/start` (`p` pilihan, dari query `?p=` disimpan dalam borang) → had `store.demo.create_limit_per_ip_per_hour` melalui `RateLimiter`; klon; `Auth::login($owner)`; simpan kata laluan sekali dalam session flash; redirect `route('store.home', ['ref'=>…])` dengan panel alu-aluan (kredensial + "cuba tambah ke troli", "lihat apa owner nampak").
  - `php artisan demo:prune` (dijadual setiap jam): kedai demo dengan `last_activity_at < now - ttl` → padam semua baris `store_id` itu (semua jadual milik kedai, termasuk users), `ImageStore::deleteStoreFiles()`, padam kedai.
  - Banner DEMO + `noindex` dalam layout storefront dan admin bila `store.is_demo`.

- [ ] **Step 1: Ujian:**

```php
public function test_landing_does_not_create_store(): void
{ $this->get('/')->assertOk()->assertSee('og:title', false); $this->assertSame(1, Store::count()); } // templat sahaja
public function test_start_creates_store_logs_in_owner_and_keeps_tag(): void
{ $r = $this->post('/demo/start', ['p' => 'ali-banjul']); $s = Store::where('is_demo', true)->first();
  $r->assertRedirect("/s/{$s->ref_code}"); $this->assertSame('ali-banjul', $s->prospect_tag); $this->assertAuthenticated(); }
public function test_start_is_rate_limited_per_ip(): void { /* request ke-6 dalam sejam → 429 */ }
public function test_template_not_reachable(): void { $this->get('/s/TEMPLATE')->assertNotFound(); }
public function test_expired_store_shows_expired_page_not_error(): void
{ $s = $this->demoStore(lastActivity: now()->subHours(25));
  $this->get("/s/{$s->ref_code}")->assertStatus(410)->assertSee(__('store.demo_expired_cta'));
  $this->get("/s/{$s->ref_code}/admin")->assertStatus(410); }
public function test_prune_deletes_rows_and_files_of_expired_stores_only(): void { /* kedai lama hilang + folder fail hilang; kedai aktif kekal */ }
public function test_demo_pages_have_banner_and_noindex(): void { /* assertSee('DEMO') dan 'noindex' */ }
```

- [ ] **Step 2:** Run `php artisan test --filter=DemoFlow` → FAIL.
- [ ] **Step 3:** Laksana. Ujian guna `STORE_MODE=demo` melalui `config(['store.mode' => 'demo'])` dalam `setUp` dan muat semula laluan (sediakan helper `RefreshesStoreRoutes`).
- [ ] **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: demo module with per-prospect stores, expiry and pruning`.

---

### Task 8: Storefront — layout, homepage, kategori, katalog, carian, butiran produk, SEO

**Files:**
- Create: `resources/views/store/layouts/app.blade.php`, `store/{home,category,search,product,404}.blade.php`, `store/partials/{header,footer,product-card,whatsapp-float,empty-state}.blade.php`, `Http/Controllers/Store/{HomeController,CategoryController,SearchController,ProductController,SitemapController}.php`, `lang/en/store.php`
- Test: `tests/Feature/Storefront/{HomeTest,CatalogTest,ProductPageTest,SeoTest}.php`

**Interfaces:**
- Consumes: `Pricing`, `Money`, `ShippingQuoter`, `WhatsApp::link()` (dicipta di sini, digunakan semula Task 10): `WhatsApp::link(string $e164, string $text): string` → `https://wa.me/{digits}?text={urlencoded}`; bila nombor kedai null, butang WhatsApp storefront menghala ke panel demo "tetapkan nombor WhatsApp anda" (demo) atau disembunyikan (klien).
- Produces: laluan `store.home`, `store.category {slug}`, `store.search ?q&category&min&max&in_stock&sort(price_asc|price_desc|newest|popular)`, `store.product {slug}`, `store.sitemap` (`/sitemap.xml`), `/robots.txt` (demo: `Disallow: /`). Partial `product-card` menerima `$product` dan memapar gambar `sm` lazy, nama, harga `Pricing::unitPrice` default-variant, badge Sale/Out of stock, butang quick add (atribut `data-variant-id`) dan tanya WhatsApp.

- [ ] **Step 1: Ujian (assertions utama):**
  - Home: hanya produk featured yang ada stok dipapar; kategori dipapar dengan label teks dan kiraan produk aktif; kategori kosong dipapar dengan teks `__('store.category_empty_ask_whatsapp')` atau disembunyikan (pilih: dipapar dengan teks itu); seksyen trust dan "How to order" wujud; tiada elemen carousel.
  - Catalog: `test_search_rice_excludes_unrelated` (produk "Rice 5kg (Sample)" muncul, "Shower gel 500ml (Sample)" tidak; padanan nama didahulukan atas padanan penerangan); `test_shows_result_count`; `test_filters_price_range_and_in_stock`; `test_sort_price_asc`; `test_no_results_has_suggestion_and_clear_filters_link`; `test_draft_and_archived_hidden`.
  - Product: `test_price_same_on_card_and_detail` (string `Money::format` sama dalam kedua-dua halaman); `test_shows_shipping_payment_returns_near_buy_button` (teks zon termurah + "from", senarai kaedah bayaran aktif, ringkasan pemulangan); `test_sku_never_rendered`; `test_share_on_whatsapp_link_has_product_url`; `test_ask_on_whatsapp_prefills_product_variant_price`; `test_out_of_stock_variant_disabled`; `test_rating_block_absent_without_reviews`; `test_unknown_slug_404_has_search_and_home`; `test_other_store_product_slug_404`.
  - SEO: `og:title`, `og:image` (gambar `lg` URL mutlak), `og:description` pada produk; JSON-LD `Product` dengan `price` dalam unit utama dan `priceCurrency`; `LocalBusiness` pada home; sitemap mengandungi URL produk aktif kedai semasa sahaja; demo → `robots.txt` `Disallow: /`.
- [ ] **Step 2:** Run → FAIL.
- [ ] **Step 3:** Laksana. Carian: `LIKE` atas `name` (berat 2) dan `short_description` (berat 1), susun ikut berat; produk berkaitan = kategori sama, ada stok, maks 4. Gaya: CSS sendiri ringan (tiada framework CSS besar) dengan pemboleh ubah warna dari `settings.theme`.
- [ ] **Step 4:** Run → PASS; `npm run build` dan sahkan saiz JS storefront ≤ 60 KB gzip.
- [ ] **Step 5:** Commit `feat: storefront catalog, product page and SEO`.

---

### Task 9: Troli (pulau Vue) dan sebut harga troli server

**Files:**
- Create: `Services/CartQuoter.php` (+ `CartQuote`, `CartQuoteLine`), `Http/Controllers/Store/CartController.php`, `resources/js/store/cart.js` (store localStorage), `resources/js/store/{CartBadge,MiniCart,CartPage,QuickAdd,VariantPicker}.vue`, `store/cart.blade.php`
- Test: `tests/Unit/CartQuoterTest.php`, `tests/Feature/Storefront/CartEndpointTest.php`

**Interfaces:**
- Consumes: `Pricing`, `ShippingQuoter`, `Money`.
- Produces:
  - `CartQuoter::quote(array $lines, ?int $zoneId): CartQuote` di mana `$lines = [['variant_id'=>int,'qty'=>int,'seen_unit_price_minor'=>?int], …]`.
  - `CartQuoteLine {variantId, productName, variantName, imageSm, qty, unitPriceMinor, lineTotalMinor, available bool, maxQty int, priceChanged bool, unavailableReason ?string}`.
  - `CartQuote {lines, subtotalMinor, shipping ?ShippingQuote, totalMinor, minOrderRemainingMinor int, freeDeliveryRemainingMinor ?int, canCheckout bool, hasPriceChanges bool}` + `toArray()` dengan rentetan berformat (`*_text`) supaya Vue tidak memformat wang.
  - `POST store.cart.quote` (JSON) → `CartQuote::toArray()`. Troli disimpan dalam localStorage kunci `cart:{ref_code}` (demo) / `cart:{host}` (klien). Keputusan: tiada jadual `carts`/`cart_items` fasa ini (Req §11 kata local storage).
  - Kad produk & butiran: quick add → toast + badge dikemas kini; badge = jumlah qty dalam localStorage, dikira semula selepas buang.
- [ ] **Step 1: Ujian:** `test_subtotal_uses_pricing`; `test_min_order_remaining` (subtotal GMD 600, min GMD 1,000 → 40000, `canCheckout=false`); `test_free_delivery_remaining`; `test_archived_or_deleted_variant_marked_unavailable` (Review Focus 2); `test_qty_over_stock_clamped_with_reason`; `test_price_changed_flag_when_seen_price_differs` (Review Focus 2); `test_unknown_variant_from_other_store_unavailable`; `test_shipping_null_until_zone_chosen` (dan `toArray()['shipping_text']` = `__('checkout.choose_area_for_shipping')`, bukan "Free"); endpoint `test_quote_endpoint_validates_input` (qty ≤ 0 → 422).
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana; Vue: halaman troli dengan +/−, buang, progress bar minimum & free delivery, pilih kawasan untuk anggaran caj, empty state dengan butang teruskan membeli, skeleton semasa quote dimuat (bukan "troli kosong" palsu). **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: cart with server-side quoting`.

---

### Task 10: Checkout, order Mod A, mesej WhatsApp

**Files:**
- Create: migrasi `orders`, `order_items`, `payments`; model; `Support/Phone.php`; `Services/OrderPlacer.php`; tambah `WhatsApp::orderMessage(Order $o): string`; `Http/Controllers/Store/CheckoutController.php`; `resources/js/store/Checkout.vue`; `store/{checkout,order-placed}.blade.php`; `lang/en/checkout.php`
- Test: `tests/Unit/PhoneTest.php`, `tests/Feature/Checkout/{PlaceOrderTest,WhatsAppMessageTest,DemoWhatsAppTest}.php`

**Interfaces:**
- Consumes: `CartQuoter::quote`, `ShippingZone`, `WhatsApp::link`.
- Produces:
  - `orders`: `store_id, number (unik per kedai, 'ORD-' + 6 aksara abjad Task 6), mode enum(whatsapp,manual,gateway), status enum(pending_payment,paid,processing,shipped,completed,cancelled,returned), buyer_name, buyer_phone, buyer_email null, recipient json null {name,phone,area,landmark,plus_code}, shipping_zone_id, shipping_snapshot json {zone_name,type,eta_text,address,landmark,plus_code}, notes null, subtotal_minor, shipping_minor, discount_minor default 0, total_minor, currency_code, payment_method_key, idempotency_key (unik per kedai), confirmed_at null, cancelled_at null, tracking_company null, tracking_number null, internal_notes null`.
  - `order_items`: `store_id, order_id, product_id null, variant_id null, product_name, variant_name, unit_price_minor, qty, line_total_minor`.
  - `payments`: `store_id, order_id, mode, method_key, holder_name, account_number, reference (= order number), status enum(pending,received,failed), amount_minor`.
  - `Phone::normalize(string $raw, string $countryCode): ?string` → E.164 atau null.
  - `OrderPlacer::place(array $validated): Order` — kira semula dengan `CartQuoter`; tolak jika `!canCheckout` atau ada `priceChanged` yang belum diakui (`accept_price_changes` false) dengan `ValidationException` yang memulangkan quote baharu; snapshot; tiada tolakan stok; idempotent pada `idempotency_key` (UUID dijana Vue sekali per percubaan) → order sedia ada dipulangkan.
  - `WhatsApp::orderMessage(Order $o): string` — baris: nombor order, setiap item (nama, varian, qty × harga), subtotal, penghantaran, jumlah, nama, telefon, kawasan/landmark/Plus Code, penerima bila ada, kaedah bayaran. Semua wang melalui `Money::format`.
  - Selepas order (`store.order.placed {number}`): nombor order, ringkasan, arahan bayaran (kaedah, pemegang, nombor, jumlah tepat, rujukan = nombor order, microcopy "Check the account holder name before paying" dan "We will never ask you to pay a different number or for your OTP"), butang "Send order on WhatsApp", pautan Track Order.
  - Demo: bila `settings.whatsapp_number` null, butang membuka panel "Enter your WhatsApp number to receive this order like a shop owner" → `POST store.demo.whatsapp` simpan nombor ternormal ke settings kedai demo → redirect ke `WhatsApp::link(nombor itu, orderMessage)`. Laluan ini 404 dalam mod klien.
- [ ] **Step 1: Ujian:**

```php
// PhoneTest (Review Focus 3)
#[DataProvider('gambia')] public function test_normalizes($in, $out) { $this->assertSame($out, Phone::normalize($in, '220')); }
public static function gambia(): array { return [['7012345','+2207012345'],['701 2345','+2207012345'],['+220 701-2345','+2207012345'],['002207012345','+2207012345'],['70123',null],['701234567890',null]]; }
```

  - PlaceOrder: `test_guest_order_with_phone_only_email_optional_no_postcode`; `test_totals_recomputed_on_server_ignore_client_total`; `test_rejects_below_min_order`; `test_price_change_requires_acknowledgement` (Review Focus 2); `test_recipient_fields_structured_when_toggle_on` (nama, telefon ternormal, kawasan wajib; landmark/Plus Code pilihan); `test_same_idempotency_key_returns_same_order` (Review Focus 4: dua POST → `Order::count()===1`); `test_snapshot_survives_product_price_change`; `test_stock_not_deducted_on_place`; `test_payment_row_has_holder_number_and_reference`.
  - WhatsAppMessage: mesej mengandungi `GMD 1,250` yang sama dengan jumlah halaman order, nombor order, landmark, penerima.
  - DemoWhatsApp: tanpa nombor → panel dipapar; POST nombor → settings dikemas kini dan redirect ke `https://wa.me/2207012345?text=…`; mod klien → 404.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana; Vue checkout: satu halaman, ringkasan melekat, butang disable + spinner semasa hantar, ralat ikut medan, label sebenar (bukan placeholder sahaja), langkah pengesahan akhir (kawasan, kaedah bayaran, jumlah) sebelum hantar, mesej rangkaian gagal dengan butang cuba semula (idempotency key dikekalkan). **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: guest checkout and WhatsApp orders`.

---

### Task 11: Aliran order — sahkan, status, batal, stok atomik

**Files:**
- Create: `Services/OrderWorkflow.php`, migrasi `audit_logs` + `Models/AuditLog.php`
- Test: `tests/Feature/OrderWorkflowTest.php`

**Interfaces:**
- Consumes: `Order`, `ProductVariant`, `InventoryMovement`.
- Produces:
  - `AuditLog::record(string $action, Model $subject, array $old = [], array $new = []): void` (isi `store_id`, `user_id` dari auth).
  - `OrderWorkflow::confirm(Order $o, User $by): void` — hanya dari `pending_payment` dan belum disahkan; dalam transaksi, setiap item: `UPDATE product_variants SET stock = stock - :qty WHERE id = :id AND stock >= :qty` (atau langkau semakan bila produk pre-order); 0 baris terkesan → rollback dan `InsufficientStockException` menamakan item; rekod `inventory_movements`; `confirmed_at=now()`; status → `processing`. (Keputusan saya: Mod A terus ke `processing` selepas disahkan; status `paid` disimpan untuk Mod B/C; penerimaan bayaran COD/manual direkod melalui `markPaymentReceived`.)
  - `OrderWorkflow::markPaymentReceived(Order $o, User $by): void` → `payments.status=received`.
  - `OrderWorkflow::transition(Order $o, string $to, User $by): void` — peralihan dibenarkan: `processing→shipped→completed`, `completed→returned`; lain → `InvalidTransitionException`.
  - `OrderWorkflow::setTracking(Order $o, string $company, string $number, User $by): void`.
  - `OrderWorkflow::cancel(Order $o, User $by): void` — dari mana-mana status sebelum `shipped`; jika `confirmed_at` ada, pulangkan stok + movement `order_cancelled`.
  - Setiap kaedah memanggil `AuditLog::record`.
- [ ] **Step 1: Ujian:** `test_confirm_deducts_stock_and_logs_movement`; `test_last_item_cannot_be_sold_twice` (stok 1, dua order qty 1, sahkan kedua-duanya → kedua gagal dengan `InsufficientStockException`, stok 0, bukan −1); `test_stock_guard_is_single_conditional_update` (stok 1; panggil `confirm` dua kali dalam dua transaksi berasingan → hanya satu berjaya). Keselamatan serentak datang daripada `UPDATE … WHERE stock >= qty` yang atomik dalam MySQL, jadi tiada ujian berbilang proses; `test_cancel_after_confirm_returns_stock`; `test_cancel_before_confirm_leaves_stock`; `test_invalid_transition_rejected`; `test_every_action_writes_audit_log`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: order workflow with atomic stock`.

---

### Task 12: Track Order dan halaman trust

**Files:**
- Create: `Http/Controllers/Store/{TrackOrderController,PageController}.php`, `store/{track,page,contact}.blade.php`, `lang/en/pages.php`
- Test: `tests/Feature/Storefront/{TrackOrderTest,TrustPagesTest}.php`

**Interfaces:**
- Consumes: `Order`, `Page`, `Phone::normalize`.
- Produces: `store.track` (GET borang, POST semak), `store.page {key}`, `store.contact`. Track memapar: status (label manusia), anggaran (`shipping_snapshot.eta_text`), tracking bila ada, nama item dan qty sahaja — tiada alamat, telefon atau jumlah bayaran. Had `throttle:10,1` per IP. Header/footer memaut semua halaman `pages` + contact; contact papar alamat, Plus Code, telefon, WhatsApp, email, waktu operasi.
- [ ] **Step 1: Ujian:** `test_track_with_number_and_phone_in_any_format`; `test_wrong_phone_gives_generic_not_found` (mesej sama seperti nombor salah); `test_track_hides_address_and_phone`; `test_track_rate_limited` (permintaan ke-11 → 429); `test_order_from_other_store_not_found`; `test_all_trust_pages_linked_in_footer`; `test_contact_shows_hours_and_whatsapp`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: track order and trust pages`.

---

### Task 13: Admin — log masuk, peranan, kerangka Inertia

**Files:**
- Create: `routes/admin.php`, `Http/Controllers/Admin/{AuthController,DashboardController}.php`, `Http/Middleware/HandleInertiaRequests.php`, `resources/js/admin/{app.js,Layout.vue,i18n.js}`, `resources/js/admin/Pages/{Login,Dashboard}.vue`, `lang/en/admin.php`, Gate dalam `AppServiceProvider`
- Test: `tests/Feature/Admin/{AuthTest,RolesTest,DashboardTest}.php`

**Interfaces:**
- Produces:
  - Gate: `view-admin` (owner, staff, viewer), `manage-catalog` & `manage-orders` (owner, staff), `manage-settings` & `export` & `view-finance` (owner). Viewer: semua halaman GET, tiada tulis.
  - Log masuk dalam laluan kedai (`admin.login`), `throttle:5,1`; pengguna hanya boleh log masuk ke kedai yang `store_id` sama; sesi tamat ikut `SESSION_LIFETIME=120`.
  - Inertia shared props: `store {name, ref_code, is_demo}`, `auth.user {name, role}`, `can {…gates}`, `t` (kandungan `lang/en/admin.php`), `flash`. `i18n.js` eksport `t(key)`.
  - Dashboard: jualan hari ini dan bulan ini (jumlah `total_minor` order disahkan, tidak dibatalkan) — hanya untuk `view-finance`; order menunggu tindakan (`pending_payment`); varian stok rendah (`stock <= low_stock_threshold`); 5 produk terlaris (qty dari `order_items` order disahkan). Setiap kad ada empty state.
- [ ] **Step 1: Ujian:** `test_owner_of_store_a_cannot_login_to_store_b`; `test_login_rate_limited`; `test_viewer_cannot_post_anything` (contoh POST produk → 403); `test_staff_cannot_open_settings`; `test_dashboard_figures` (dengan 2 order disahkan + 1 batal); `test_dashboard_hides_sales_for_staff`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: admin auth, roles and dashboard`.

---

### Task 14: Admin — produk, varian, gambar, kategori

**Files:**
- Create: `Http/Controllers/Admin/{ProductController,CategoryController}.php`, `Http/Requests/Admin/ProductRequest.php`, `resources/js/admin/Pages/Products/{Index,Edit}.vue`, `Pages/Categories/{Index,Edit}.vue`
- Test: `tests/Feature/Admin/{ProductAdminTest,CategoryAdminTest}.php`

**Interfaces:**
- Consumes: `ImageStore`, `SalePriceBelowRegular`, `AuditLog::record`, Gate `manage-catalog`.
- Produces: CRUD dengan arkib (tiada padam keras untuk produk yang ada dalam order). Borang menerima harga dalam unit utama (`1250`) dan menukar ke minor di request. Senarai produk: carian, tapis status, stok rendah, kemas kini stok pukal (`PATCH admin.products.stock` dengan `[{variant_id, stock}]`, rekod movement `manual`). Amaran dan sekatan sale tidak sah. Perubahan harga/stok direkod dalam audit log.
- [ ] **Step 1: Ujian:** `test_create_product_with_variants_and_images`; `test_sale_price_not_lower_is_rejected_with_field_error`; `test_bulk_stock_update_records_movements`; `test_archive_hides_from_storefront`; `test_cannot_edit_other_store_product` (Review Focus 1: id produk kedai lain → 404); `test_price_change_audited`; `test_category_with_parent_and_sort`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana; setiap halaman ada loading, empty ("No products yet — add your first product"), ralat ikut medan, toast simpan berjaya. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: admin catalog management`.

---

### Task 15: Admin — order dan pelanggan

**Files:**
- Create: `Http/Controllers/Admin/{OrderController,CustomerController}.php`, `resources/js/admin/Pages/Orders/{Index,Show}.vue`, `Pages/Customers/Index.vue`
- Test: `tests/Feature/Admin/{OrderAdminTest,CustomerAdminTest}.php`

**Interfaces:**
- Consumes: `OrderWorkflow` (semua kaedah Task 11), `WhatsApp::link`, Gate `manage-orders`, `export`.
- Produces: senarai order (tapis status, carian nombor/nama/telefon, terbaru dahulu); butiran order (semua medan snapshot, penerima, Plus Code, bayaran, tracking, nota dalaman, sejarah audit); tindakan: Sahkan order, Tandakan bayaran diterima, ubah status, masuk tracking, batal, "Send status on WhatsApp" (pautan `wa.me` ke telefon pembeli dengan status + pautan Track Order). Ralat `InsufficientStockException` dipapar menamakan item. Pelanggan = himpunan order ikut `buyer_phone` (tiada jadual pelanggan): nama, telefon, bilangan order, jumlah belian; eksport CSV (`export` sahaja).
- [ ] **Step 1: Ujian:** `test_confirm_from_admin_deducts_stock`; `test_confirm_insufficient_stock_shows_item_error`; `test_status_change_records_who_and_when`; `test_cannot_view_other_store_order_by_id` (Review Focus 1); `test_search_by_phone_any_format`; `test_customers_grouped_by_phone`; `test_csv_export_owner_only`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana (pembatalan item / jana invois PDF ialah grow — butang tidak dipapar). **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: admin orders and customers`.

---

### Task 16: Admin — settings, zon, halaman kandungan, checklist publish

**Files:**
- Create: `Http/Controllers/Admin/{SettingsController,ShippingZoneController,PageAdminController}.php`, `Services/PublishChecklist.php`, `resources/js/admin/Pages/Settings/{General,Theme,Payments,Checkout}.vue`, `Pages/Shipping/Index.vue`, `Pages/Pages/Edit.vue`, `Pages/Checklist.vue`
- Test: `tests/Feature/Admin/{SettingsTest,ShippingZoneAdminTest,PublishChecklistTest}.php`

**Interfaces:**
- Consumes: `StoreSettings`, `ShippingZone`, `Page`, `ImageStore` (logo), Gate `manage-settings`.
- Produces:
  - Settings boleh ubah: identiti, WhatsApp (dinormalkan), mata wang (kod, simbol, format, perpuluhan), tema (3 warna; ditolak jika kontras teks putih/hitam atas warna utama < 4.5:1 — `Contrast::ratio(string $hex1, string $hex2): float` dalam `Support/Contrast.php`), minimum order, ambang free delivery, kaedah bayaran (hidup/mati, pemegang, nombor), cukai. Perubahan nampak serta-merta di storefront. Audit log.
  - `PublishChecklist::items(Store $s): array<int, array{key:string, label:string, done:bool, waived:bool}>` meliputi Req §28 yang boleh disemak oleh sistem (identiti, alamat & waktu, WhatsApp, ≥1 produk aktif bergambar, featured ada stok, zon aktif, kaedah bayaran dengan pemegang, 8 halaman tidak kosong). Owner boleh "waive" item secara sedar (disimpan dalam `store_settings.checklist_waivers` json). Kedai demo: checklist dipapar untuk tunjuk ciri; tiada sekatan publish.
- [ ] **Step 1: Ujian:** `test_theme_low_contrast_rejected` (`#FFFF00` dengan teks putih → ralat); `Contrast::ratio('#000000','#FFFFFF') == 21.0`; `test_settings_change_visible_on_storefront_immediately` (tukar nama kedai → home papar nama baharu); `test_inactive_zone_hidden_from_checkout`; `test_checklist_detects_missing_payment_holder`; `test_waived_item_counts_as_resolved`; `test_staff_forbidden`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: admin settings, shipping zones, pages and publish checklist`.

---

### Task 17: Halaman platform SyahmiLab (senarai kedai demo)

**Files:**
- Create: `app/Demo/Http/PlatformController.php`, `resources/views/demo/platform.blade.php` (Blade ringkas, bukan Inertia), arahan `php artisan platform:admin {email}` (cipta/set kata laluan pengguna `role=platform`, `store_id=null`)
- Test: `tests/Feature/PlatformTest.php`

**Interfaces:**
- Produces: `GET /platform` (mod demo sahaja; log masuk `/platform/login`, `throttle:5,1`; hanya `role=platform`): jadual kedai demo — tag, ref code (pautan ke storefront), dicipta, aktiviti terakhir, luput dalam, bilangan produk, bilangan order; disusun aktiviti terakhir. Kiraan dengan `withoutGlobalScope` + `withCount`.
- [ ] **Step 1: Ujian:** `test_lists_demo_stores_with_counts_and_tag`; `test_owner_of_demo_store_forbidden`; `test_not_available_in_client_mode` (404); `test_platform_command_creates_user`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Laksana. **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `feat: platform page listing demo stores`.

---

### Task 18: Laluan penuh dan semakan telefon sebenar

**Files:**
- Create: `tests/Feature/EndToEndDemoTest.php`, `docs/deploy-demo.md` (langkah deploy ke `ecommerce.syahmilab.my`: `.env` `STORE_MODE=demo`, migrate, `db:seed --class=TemplateStoreSeeder`, `platform:admin`, cron `* * * * * php artisan schedule:run`, `storage:link`)

**Interfaces:**
- Consumes: semua task.

- [ ] **Step 1: Ujian hujung ke hujung (HTTP, tanpa pelayar):** mula demo dengan `?p=test` → home → carian → produk → quote troli → checkout → order placed → set nombor WhatsApp demo → redirect wa.me → admin: order muncul, sahkan, stok turun, status shipped dengan tracking → Track Order papar tracking → platform papar 1 order untuk tag `test`. Kedai demo kedua tidak nampak order itu.
- [ ] **Step 2:** Run `php artisan test` → semua PASS.
- [ ] **Step 3: Semakan manual tujuh keadaan UI (Req §21)** pada telefon Android sebenar dengan Chrome DevTools throttling "Slow 3G": loading, empty (troli, kategori kosong, tiada order), no results + 404, error (borang, rangkaian dimatikan semasa checkout → cuba semula tanpa order berganda), success, out of stock/disabled, payment pending (order belum disahkan dalam Track Order). Catat hasil dalam `docs/deploy-demo.md` bahagian "Semakan".
- [ ] **Step 4:** Sahkan pratonton pautan dalam WhatsApp sebenar untuk `/` dan satu halaman produk (gambar + tajuk keluar).
- [ ] **Step 5:** Commit `test: end-to-end demo flow and deploy notes`.

---

## Diluar plan ini (sengaja)

Mod B/C, kupon, invois PDF, review, akaun pelanggan, import CSV, notifikasi email, penukar mata wang, kedai RM/BM, togol dua pasaran — semuanya fasa grow/kemudian ikut design §2.
