<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class ProductAdminTest extends AdminTestCase
{
    private function scope(): void
    {
        app(CurrentStore::class)->set($this->store);
    }

    private function payload(array $over = []): array
    {
        return $over + [
            'name' => 'Test Rice', 'price' => '1250', 'status' => 'active',
            'variants' => [['name' => '5kg', 'stock' => 7, 'low_stock_threshold' => 2]],
        ];
    }

    public function test_create_product_with_variants_and_images(): void
    {
        $this->scope();
        $cat = Category::first();
        $res = $this->actingAs($this->userWithRole('owner'))->post($this->url('/products'), $this->payload([
            'price' => '12.50', 'categories' => [$cat->id],
            'variants' => [['name' => '5kg', 'stock' => 7, 'low_stock_threshold' => 2, 'price' => '20'], ['name' => '10kg', 'stock' => 3, 'low_stock_threshold' => 1]],
            'images' => [UploadedFile::fake()->image('a.jpg', 600, 600)],
        ]));

        $p = Product::where('name', 'Test Rice')->firstOrFail();
        $res->assertRedirect($this->url("/products/{$p->id}/edit"));
        $this->assertSame(1250, $p->price_minor);
        $this->assertCount(2, $p->variants);
        $this->assertSame(2000, $p->variants[0]->price_minor);
        $this->assertNull($p->variants[1]->price_minor);
        $this->assertSame([$cat->id], $p->categories->pluck('id')->all());
        $img = $p->images()->firstOrFail();
        $this->assertTrue($img->is_primary);
        Storage::disk('public')->assertExists($img->path_md);
    }

    public function test_price_parsing_is_exact_and_strict(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->post($this->url('/products'), $this->payload(['name' => 'P1', 'price' => '0.29']))->assertSessionHasNoErrors();
        $this->scope();
        $this->assertSame(29, Product::where('name', 'P1')->value('price_minor'));
        foreach (['12.345', '-5', 'abc', '1,250'] as $bad) {
            $this->actingAs($owner)->post($this->url('/products'), $this->payload(['name' => 'Bad', 'price' => $bad]))->assertSessionHasErrors('price');
        }
        $this->assertSame(0, Product::where('name', 'Bad')->count());
    }

    public function test_sale_price_not_lower_is_rejected_with_field_error(): void
    {
        $this->actingAs($this->userWithRole('owner'))
            ->post($this->url('/products'), $this->payload(['sale_price' => '1250']))
            ->assertSessionHasErrors('sale_price_minor');
        $this->scope();
        $this->assertSame(0, Product::where('name', 'Test Rice')->count());
    }

    public function test_bulk_stock_update_records_movements(): void
    {
        $this->scope();
        [$a, $b] = ProductVariant::take(2)->get();
        $a->update(['stock' => 10]);
        $b->update(['stock' => 4]);

        $this->actingAs($this->userWithRole('staff'))->patch($this->url('/products/stock'), ['stock' => [
            ['variant_id' => $a->id, 'stock' => 15, 'stock_loaded' => 10], ['variant_id' => $b->id, 'stock' => 4, 'stock_loaded' => 4],
        ]])->assertRedirect();

        $this->assertSame(15, $a->fresh()->stock);
        $m = InventoryMovement::where('variant_id', $a->id)->where('reason', 'manual')->get();
        $this->assertCount(1, $m);
        $this->assertSame(5, $m[0]->change);
        $this->assertSame(0, InventoryMovement::where('variant_id', $b->id)->count()); // unchanged -> no movement
        $this->assertSame(1, AuditLog::where('action', 'stock.updated')->count());
    }

    public function test_bulk_stock_rejects_other_store_variant_and_bad_values(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = Product::factory()->create();
        $fv = $foreign->variants()->first();
        $this->scope();
        $mine = ProductVariant::first();
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->patch($this->url('/products/stock'), ['stock' => [['variant_id' => $fv->id, 'stock' => 99, 'stock_loaded' => 10]]])->assertSessionHasErrors('stock.0.variant_id');
        $this->actingAs($owner)->patch($this->url('/products/stock'), ['stock' => [['variant_id' => $mine->id, 'stock' => -1, 'stock_loaded' => $mine->stock]]])->assertSessionHasErrors('stock.0.stock');
        $this->assertSame(10, $fv->fresh()->stock);
    }

    public function test_archive_hides_from_storefront(): void
    {
        $this->scope();
        $p = Product::active()->first();
        $this->get('/s/'.$this->store->ref_code.'/p/'.$p->slug)->assertOk();
        $this->actingAs($this->userWithRole('owner'))->put($this->url("/products/{$p->id}"), $this->payload([
            'name' => $p->name, 'price' => '10', 'status' => 'archived', 'variants' => [['id' => $p->variants[0]->id, 'name' => 'D', 'stock' => $p->variants[0]->stock, 'stock_loaded' => $p->variants[0]->stock, 'low_stock_threshold' => 1]],
        ]))->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/s/'.$this->store->ref_code.'/p/'.$p->slug)->assertNotFound();
    }

    public function test_delete_archives_when_ordered_else_removes_and_cleans_images(): void
    {
        $this->scope();
        $ordered = Product::first();
        $o = Order::create(['number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => [], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid()]);
        $o->items()->create(['product_id' => $ordered->id, 'product_name' => 'x', 'variant_name' => 'D', 'unit_price_minor' => 100, 'qty' => 1, 'line_total_minor' => 100]);
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->delete($this->url("/products/{$ordered->id}"))->assertRedirect();
        $this->assertSame('archived', $ordered->fresh()->status);

        $free = Product::factory()->create();
        Storage::disk('public')->put("stores/{$this->store->id}/products/x_sm.webp", 'x');
        ProductImage::create(['product_id' => $free->id, 'path_sm' => "stores/{$this->store->id}/products/x_sm.webp", 'path_md' => 'template/keep.webp', 'path_lg' => 'template/keep.webp']);
        Storage::disk('public')->put('template/keep.webp', 'x');
        $this->actingAs($owner)->delete($this->url("/products/{$free->id}"))->assertRedirect();
        $this->assertNull(Product::find($free->id));
        Storage::disk('public')->assertMissing("stores/{$this->store->id}/products/x_sm.webp");
        Storage::disk('public')->assertExists('template/keep.webp');
    }

    public function test_cannot_edit_other_store_product(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = Product::factory()->create();
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get($this->url("/products/{$foreign->id}/edit"))->assertNotFound();
        $this->actingAs($owner)->put($this->url("/products/{$foreign->id}"), $this->payload())->assertNotFound();
        $this->actingAs($owner)->delete($this->url("/products/{$foreign->id}"))->assertNotFound();
    }

    public function test_cannot_attach_other_store_category(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = Category::factory()->create();
        $this->actingAs($this->userWithRole('owner'))->post($this->url('/products'), $this->payload(['categories' => [$foreign->id]]))
            ->assertSessionHasErrors('categories.0');
        $this->scope();
        $this->assertSame(0, Product::where('name', 'Test Rice')->count());
    }

    public function test_price_change_audited(): void
    {
        $this->scope();
        $p = Product::first();
        $v = $p->variants[0];
        $this->actingAs($this->userWithRole('owner'))->put($this->url("/products/{$p->id}"), $this->payload([
            'name' => $p->name, 'price' => '99', 'status' => 'active', 'variants' => [['id' => $v->id, 'name' => 'D', 'stock' => $v->stock, 'stock_loaded' => $v->stock, 'low_stock_threshold' => 5]],
        ]))->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'product.updated')->firstOrFail();
        $this->assertSame(9900, $log->new['price_minor']);
        $this->assertSame($p->price_minor, $log->old['price_minor']);
    }

    public function test_viewer_cannot_create_staff_can(): void
    {
        $this->actingAs($this->userWithRole('viewer'))->post($this->url('/products'), $this->payload())->assertForbidden();
        $this->actingAs($this->userWithRole('staff'))->post($this->url('/products'), $this->payload())->assertRedirect();
        $this->scope();
        $this->assertSame(1, Product::where('name', 'Test Rice')->count());
    }

    public function test_index_search_filter_and_low_stock(): void
    {
        $this->scope();
        $p = Product::first();
        ProductVariant::query()->update(['stock' => 100, 'low_stock_threshold' => 5]);
        $p->variants()->first()->update(['stock' => 1]);
        $owner = $this->userWithRole('viewer');

        $this->actingAs($owner)->get($this->url('/products?low=1'))->assertInertia(fn (Assert $a) => $a->component('Products/Index')->has('products.data', 1)->where('products.data.0.id', $p->id));
        $this->actingAs($owner)->get($this->url('/products?q='.urlencode($p->name)))->assertInertia(fn (Assert $a) => $a->where('products.data.0.id', $p->id));
        $this->actingAs($owner)->get($this->url('/products?status=archived'))->assertInertia(fn (Assert $a) => $a->has('products.data', 0));
    }

    public function test_image_delete_removes_files(): void
    {
        $this->scope();
        $p = Product::first();
        $this->actingAs($this->userWithRole('owner'))->put($this->url("/products/{$p->id}"), $this->payload([
            'name' => $p->name, 'variants' => [['id' => $p->variants[0]->id, 'name' => 'D', 'stock' => $p->variants[0]->stock, 'stock_loaded' => $p->variants[0]->stock, 'low_stock_threshold' => 1]],
            'images' => [UploadedFile::fake()->image('n.png', 400, 400)],
        ]))->assertSessionHasNoErrors();
        $img = $p->images()->reorder('id', 'desc')->first();
        $this->assertStringStartsWith("stores/{$this->store->id}/", $img->path_md);

        $this->actingAs($this->userWithRole('owner'))->delete($this->url("/products/{$p->id}/images/{$img->id}"))->assertRedirect();
        $this->assertNull(ProductImage::find($img->id));
        Storage::disk('public')->assertMissing($img->path_md);
    }

    private function putVariants(Product $p, array $variants)
    {
        return $this->actingAs($this->userWithRole('owner'))->put($this->url("/products/{$p->id}"), $this->payload(['name' => $p->name, 'variants' => $variants]));
    }

    private function orderVariant(ProductVariant $v): void
    {
        $o = Order::create(['number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => [], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid()]);
        $o->items()->create(['product_id' => $v->product_id, 'variant_id' => $v->id, 'product_name' => 'x', 'variant_name' => 'D', 'unit_price_minor' => 100, 'qty' => 1, 'line_total_minor' => 100]);
    }

    public function test_ordered_variant_cannot_be_removed_unordered_can(): void
    {
        $this->scope();
        $p = Product::first();
        $keep = $p->variants[0];
        $extra = $p->variants()->create(['name' => 'Extra', 'stock' => 3]);
        $row = fn ($v) => ['id' => $v->id, 'name' => $v->name, 'stock' => $v->stock, 'stock_loaded' => $v->stock, 'low_stock_threshold' => 1];
        $this->orderVariant($extra);

        $this->putVariants($p, [$row($keep)])->assertSessionHasErrors('variants');
        $this->assertNotNull(ProductVariant::find($extra->id));

        $free = $p->variants()->create(['name' => 'Free', 'stock' => 3]);
        $this->putVariants($p, [$row($keep), $row($extra)])->assertSessionHasNoErrors();
        $this->assertNull(ProductVariant::find($free->id));
    }

    public function test_unrelated_edit_does_not_overwrite_stock_decremented_meanwhile(): void
    {
        $this->scope();
        $p = Product::first();
        $v = $p->variants[0];
        $v->update(['stock' => 10]);
        $v->update(['stock' => 8]); // order confirmed after the form loaded stock 10

        $this->putVariants($p, [['id' => $v->id, 'name' => 'Renamed', 'stock' => 10, 'stock_loaded' => 10, 'low_stock_threshold' => 1]])->assertSessionHasNoErrors();
        $this->assertSame(8, $v->fresh()->stock);
        $this->assertSame('Renamed', $v->fresh()->name);
        $this->assertSame(0, InventoryMovement::where('variant_id', $v->id)->count());
    }

    public function test_stock_change_when_it_moved_underneath_errors_in_form_and_bulk(): void
    {
        $this->scope();
        $p = Product::first();
        $v = $p->variants[0];
        $v->update(['stock' => 8]);

        $this->putVariants($p, [['id' => $v->id, 'name' => 'Renamed', 'stock' => 20, 'stock_loaded' => 10, 'low_stock_threshold' => 1]])->assertSessionHasErrors('variants.0.stock');
        $this->actingAs($this->userWithRole('owner'))->patch($this->url('/products/stock'), ['stock' => [['variant_id' => $v->id, 'stock' => 20, 'stock_loaded' => 10]]])->assertSessionHasErrors('stock.0.stock');
        $this->assertSame(8, $v->fresh()->stock);
        $this->assertNotSame('Renamed', $v->fresh()->name); // nothing written
    }

    public function test_invalid_product_input_is_rejected_per_field(): void
    {
        $owner = $this->userWithRole('owner');
        $bad = $this->payload([
            'name' => str_repeat('x', 300), 'status' => 'bogus', 'weight_grams' => -1, 'sale_starts_at' => 'nope',
            'categories' => ['abc'], 'variants' => [['name' => '', 'stock' => -2, 'low_stock_threshold' => 'x', 'price' => '1.234']],
        ]);
        $this->actingAs($owner)->post($this->url('/products'), $bad)->assertSessionHasErrors([
            'name', 'status', 'weight_grams', 'sale_starts_at', 'categories.0', 'variants.0.name', 'variants.0.stock', 'variants.0.low_stock_threshold', 'variants.0.price',
        ]);
        $this->actingAs($owner)->post($this->url('/products'), $this->payload(['variants' => []]))->assertSessionHasErrors('variants');
        $this->scope();
        $this->assertSame(0, Product::where('name', 'Test Rice')->count());
    }

    public function test_invalid_image_upload_is_rejected(): void
    {
        $before = Product::withoutGlobalScopes()->count();
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->post($this->url('/products'), $this->payload(['images' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('images.0');
        $this->assertSame($before, Product::withoutGlobalScopes()->count());

        $p = Product::first();
        $this->actingAs($owner)->put($this->url("/products/{$p->id}"), $this->payload(['name' => 'Renamed', 'images' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]]))
            ->assertSessionHasErrors('images.0');
        $this->assertNotSame('Renamed', $p->fresh()->name);
    }

    public function test_image_delete_requires_matching_product_and_store(): void
    {
        $this->scope();
        [$a, $b] = Product::take(2)->get();
        $img = $a->images()->first();
        $this->actingAs($this->userWithRole('owner'))->delete($this->url("/products/{$b->id}/images/{$img->id}"))->assertNotFound();
        $this->actingAs($this->userWithRole('owner'))->delete($this->url('/products/999999/images/1'))->assertNotFound();
        $this->assertNotNull(ProductImage::find($img->id));
    }

    public function test_bulk_stock_requires_well_formed_payload(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->patch($this->url('/products/stock'), [])->assertSessionHasErrors('stock');
        $this->actingAs($owner)->patch($this->url('/products/stock'), ['stock' => [['variant_id' => 'x', 'stock' => 'y']]])->assertSessionHasErrors(['stock.0.variant_id', 'stock.0.stock', 'stock.0.stock_loaded']);
    }

    public function test_array_search_term_does_not_crash_listing(): void
    {
        $this->actingAs($this->userWithRole('owner'))->get($this->url('/products?q[]=x'))->assertOk();
    }

    public function test_index_pages_by_eight(): void
    {
        $this->scope();
        Product::factory()->count(11)->create();
        $total = Product::count();
        $last = (int) ceil($total / 8);
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get($this->url('/products'))->assertInertia(fn (Assert $a) => $a->has('products.data', 8)->where('products.total', $total)->where('products.per_page', 8));
        $this->actingAs($owner)->get($this->url("/products?page=$last"))->assertInertia(fn (Assert $a) => $a->has('products.data', $total - 8 * ($last - 1)));
    }

    public function test_index_rows_carry_sale_price_categories_and_sold(): void
    {
        $this->scope();
        $p = Product::factory()->create(['name' => 'Zest Rice', 'sku' => 'ZR-1', 'price_minor' => 100000, 'sale_price_minor' => 80000]);
        $plain = Product::factory()->create(['name' => 'Zest Oil', 'price_minor' => 50000]);
        $p->syncCategories([Category::factory()->create(['name' => 'B'])->id, Category::factory()->create(['name' => 'A'])->id, Category::factory()->create(['name' => 'C'])->id]);
        $p->variants()->first()->update(['stock' => 0]);
        $order = function (array $attrs, int $qty) use ($p) {
            $o = Order::create($attrs + ['number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'paid', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345',
                'shipping_snapshot' => [], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid()]);
            $o->items()->create(['product_id' => $p->id, 'product_name' => 'x', 'variant_name' => 'D', 'unit_price_minor' => 100, 'qty' => $qty, 'line_total_minor' => 100 * $qty]);
        };
        $order(['confirmed_at' => now()->subDays(2)], 3);
        $order(['confirmed_at' => now()->subDays(1)], 4);
        $order(['confirmed_at' => now()->subDays(40)], 5);
        $order(['confirmed_at' => now(), 'cancelled_at' => now(), 'status' => 'cancelled'], 9);
        $order(['status' => 'pending_payment'], 2);
        $settings = $this->store->settings;

        $this->actingAs($this->userWithRole('viewer'))->get($this->url('/products?q=Zest'))->assertInertia(fn (Assert $a) => $a
            ->where('products.data.0.id', $plain->id)->where('products.data.0.regularPrice', null)->where('products.data.0.sold', 0)
            ->where('products.data.0.price', Money::format(50000, $settings))->where('products.data.0.categories', [])
            ->where('products.data.1.price', Money::format(80000, $settings))->where('products.data.1.regularPrice', Money::format(100000, $settings))
            ->where('products.data.1.sku', 'ZR-1')->where('products.data.1.categories', ['A', 'B', 'C'])
            ->where('products.data.1.sold', 7)->where('products.data.1.variants.0.out', true));
    }

    public function test_view_renders_the_edit_form_read_only_for_every_role(): void
    {
        $this->scope();
        $p = Product::factory()->create();
        $owner = $this->userWithRole('owner');
        $edit = $this->actingAs($owner)->get($this->url("/products/{$p->id}/edit"))->viewData('page')['props'];
        $show = $this->actingAs($owner)->get($this->url("/products/{$p->id}"))->assertInertia(fn (Assert $a) => $a->component('Products/Edit')->where('readonly', true))->viewData('page')['props'];
        foreach (['product', 'categories', 'urls'] as $k) {
            $this->assertSame($edit[$k], $show[$k], $k);
        }
        $this->assertArrayNotHasKey('readonly', $edit);

        $viewer = $this->userWithRole('viewer');
        $this->actingAs($viewer)->get($this->url("/products/{$p->id}"))->assertOk();
        $this->actingAs($viewer)->get($this->url("/products/{$p->id}/edit"))->assertForbidden();
        $this->actingAs($viewer)->put($this->url("/products/{$p->id}"), $this->payload())->assertForbidden();
        $this->actingAs($viewer)->delete($this->url("/products/{$p->id}"))->assertForbidden();
        $this->actingAs($viewer)->get($this->url('/products?q='.urlencode($p->name)))->assertInertia(fn (Assert $a) => $a->where('products.data.0.viewUrl', route('admin.products.show', $p->id)));

        $this->actingAs($owner)->get($this->url('/products/999999'))->assertNotFound();
        app(CurrentStore::class)->set(Store::factory()->create());
        $foreign = Product::factory()->create();
        $this->actingAs($owner)->get($this->url("/products/{$foreign->id}"))->assertNotFound();
    }
}
