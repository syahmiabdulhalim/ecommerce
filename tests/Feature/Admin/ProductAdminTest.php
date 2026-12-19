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
            ['variant_id' => $a->id, 'stock' => 15], ['variant_id' => $b->id, 'stock' => 4],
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

        $this->actingAs($owner)->patch($this->url('/products/stock'), ['stock' => [['variant_id' => $fv->id, 'stock' => 99]]])->assertSessionHasErrors('stock.0.variant_id');
        $this->actingAs($owner)->patch($this->url('/products/stock'), ['stock' => [['variant_id' => $mine->id, 'stock' => -1]]])->assertSessionHasErrors('stock.0.stock');
        $this->assertSame(10, $fv->fresh()->stock);
    }

    public function test_archive_hides_from_storefront(): void
    {
        $this->scope();
        $p = Product::active()->first();
        $this->get('/s/'.$this->store->ref_code.'/p/'.$p->slug)->assertOk();
        $this->actingAs($this->userWithRole('owner'))->put($this->url("/products/{$p->id}"), $this->payload([
            'name' => $p->name, 'price' => '10', 'status' => 'archived', 'variants' => [['id' => $p->variants[0]->id, 'name' => 'D', 'stock' => 1, 'low_stock_threshold' => 1]],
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
            'name' => $p->name, 'price' => '99', 'status' => 'active', 'variants' => [['id' => $v->id, 'name' => 'D', 'stock' => $v->stock, 'low_stock_threshold' => 5]],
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
            'name' => $p->name, 'variants' => [['id' => $p->variants[0]->id, 'name' => 'D', 'stock' => 1, 'low_stock_threshold' => 1]],
            'images' => [UploadedFile::fake()->image('n.png', 400, 400)],
        ]))->assertSessionHasNoErrors();
        $img = $p->images()->reorder('id', 'desc')->first();
        $this->assertStringStartsWith("stores/{$this->store->id}/", $img->path_md);

        $this->actingAs($this->userWithRole('owner'))->delete($this->url("/products/{$p->id}/images/{$img->id}"))->assertRedirect();
        $this->assertNull(ProductImage::find($img->id));
        Storage::disk('public')->assertMissing($img->path_md);
    }
}
