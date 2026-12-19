<?php

namespace Tests\Feature;

use App\Demo\DemoStoreCloner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Support\CurrentStore;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoStoreClonerTest extends TestCase
{
    use RefreshDatabase;

    private function seedTemplate(int $px = 240): void
    {
        app(TemplateStoreSeeder::class)->withImageSize($px)->run();
    }

    private function template(): Store
    {
        Storage::fake('public');
        $this->seedTemplate();

        return Store::where('ref_code', config('store.demo.template_ref'))->firstOrFail();
    }

    private function rows(string $model, Store $s): int
    {
        return $model::withoutGlobalScopes()->where('store_id', $s->id)->count();
    }

    public function test_template_seed_content(): void
    {
        $t = $this->template();
        $this->assertTrue($t->is_template);
        $this->assertGreaterThanOrEqual(8, $this->rows(Category::class, $t));
        $this->assertGreaterThanOrEqual(28, $this->rows(Product::class, $t));
        $this->assertSame(8, $this->rows(Page::class, $t));
        $this->assertSame(6, $this->rows(ShippingZone::class, $t));
        $this->assertSame(0, Product::withoutGlobalScopes()->where('store_id', $t->id)->where('name', 'not like', '%(Sample)')->count());
        $this->assertSame(Product::withoutGlobalScopes()->where('store_id', $t->id)->count(), $this->rows(ProductImage::class, $t));
        $this->assertSame(3, ProductVariant::withoutGlobalScopes()->where('store_id', $t->id)->selectRaw('count(*) c')->groupBy('product_id')->orderByDesc('c')->value('c'));
        $this->assertSame('GMD', $t->settings->currency_code);
        $this->assertCount(5, $t->settings->payment_methods);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->template();
        $this->seedTemplate();
        $this->assertSame(1, Store::where('is_template', true)->count());
    }

    public function test_clone_copies_catalog_with_new_ids_and_store(): void
    {
        $t = $this->template();
        $r = app(DemoStoreCloner::class)->clone($t, 'acme');
        $c = $r['store'];

        $this->assertNotSame($t->id, $c->id);
        $this->assertTrue($c->is_demo);
        $this->assertFalse($c->is_template);
        $this->assertSame('acme', $c->prospect_tag);
        foreach ([Category::class, Product::class, ProductVariant::class, ProductImage::class, ShippingZone::class, Page::class] as $m) {
            $this->assertSame($this->rows($m, $t), $this->rows($m, $c), $m);
            $this->assertSame(0, $m::withoutGlobalScopes()->where('store_id', $c->id)->whereIn('id', $m::withoutGlobalScopes()->where('store_id', $t->id)->pluck('id'))->count());
        }
        $this->assertSame($t->settings->payment_methods, $c->settings->payment_methods);

        $cloneIds = Category::withoutGlobalScopes()->where('store_id', $c->id)->pluck('id');
        $children = Category::withoutGlobalScopes()->where('store_id', $c->id)->whereNotNull('parent_id')->get();
        $this->assertGreaterThan(0, $children->count());
        foreach ($children as $child) {
            $this->assertTrue($cloneIds->contains($child->parent_id));
        }
        $pivot = fn ($s) => \DB::table('category_product')->whereIn('product_id', Product::withoutGlobalScopes()->where('store_id', $s->id)->pluck('id'))->count();
        $this->assertSame($pivot($t), $pivot($c));
        $this->assertSame(
            Product::withoutGlobalScopes()->where('store_id', $t->id)->orderBy('slug')->pluck('slug')->all(),
            Product::withoutGlobalScopes()->where('store_id', $c->id)->orderBy('slug')->pluck('slug')->all(),
        );
    }

    public function test_clone_restores_current_store(): void
    {
        $t = $this->template();
        app(DemoStoreCloner::class)->clone($t, null);
        $this->assertFalse(app(CurrentStore::class)->has());

        app(CurrentStore::class)->set($t);
        app(DemoStoreCloner::class)->clone($t, null);
        $this->assertSame($t->id, app(CurrentStore::class)->id());
    }

    public function test_clone_creates_owner_with_password(): void
    {
        $t = $this->template();
        $r = app(DemoStoreCloner::class)->clone($t, null);

        $this->assertSame(12, strlen($r['password']));
        $this->assertSame('owner@'.strtolower($r['store']->ref_code).'.demo', $r['owner']->email);
        $this->assertSame('owner', $r['owner']->role);
        $this->assertSame($r['store']->id, $r['owner']->store_id);
        $this->assertTrue(Hash::check($r['password'], $r['owner']->fresh()->password));
    }

    public function test_editing_clone_does_not_touch_template(): void
    {
        $t = $this->template();
        $c = app(DemoStoreCloner::class)->clone($t, null)['store'];
        $before = Product::withoutGlobalScopes()->where('store_id', $t->id)->orderBy('slug')->pluck('price_minor', 'slug');

        Product::withoutGlobalScopes()->where('store_id', $c->id)->update(['price_minor' => 1]);

        $this->assertEquals($before, Product::withoutGlobalScopes()->where('store_id', $t->id)->orderBy('slug')->pluck('price_minor', 'slug'));
    }

    public function test_reseed_keeps_clone_image_files(): void
    {
        $t = $this->template();
        $c = app(DemoStoreCloner::class)->clone($t, null)['store'];
        $this->seedTemplate();

        $paths = ProductImage::withoutGlobalScopes()->where('store_id', $c->id)->pluck('path_md');
        $this->assertNotEmpty($paths);
        foreach ($paths as $p) {
            Storage::disk('public')->assertExists($p);
        }
    }

    public function test_ref_code_unique_and_unambiguous(): void
    {
        $t = $this->template();
        $a = app(DemoStoreCloner::class)->clone($t, null)['store'];
        $b = app(DemoStoreCloner::class)->clone($t, null)['store'];

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $a->ref_code);
        $this->assertNotSame($a->ref_code, $b->ref_code);
    }
}
