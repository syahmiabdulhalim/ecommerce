<?php

namespace Tests\Feature;

use App\Demo\DemoStoreCloner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SamplePhotosTest extends TestCase
{
    use RefreshDatabase;

    private function credits(): array
    {
        return json_decode(file_get_contents(database_path('seeders/images/CREDITS.json')), true);
    }

    public function test_every_photo_has_a_file_and_a_full_credit(): void
    {
        $credits = $this->credits();
        $files = array_column($credits, 'file');
        foreach ($credits as $c) {
            foreach (['file', 'subject', 'title', 'author', 'licence', 'source'] as $k) {
                $this->assertNotEmpty($c[$k] ?? null, "$k missing for ".($c['file'] ?? '?'));
            }
            $this->assertMatchesRegularExpression('/^(Public domain|CC0|CC BY(-SA)? [\d.]+)$/', $c['licence']);
            $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/File:', $c['source']);
            $this->assertFileExists(base_path($c['file']));
            $this->assertLessThanOrEqual(200 * 1024, filesize(base_path($c['file'])), $c['file']);
        }
        foreach (array_keys((new \ReflectionClassConstant(TemplateStoreSeeder::class, 'PRODUCTS'))->getValue()) as $i) {
            $this->assertContains('database/seeders/images/products/'.TemplateStoreSeeder::productPhotoKey($i).'.webp', $files);
        }
        foreach (TemplateStoreSeeder::categoryKeys() as $key) {
            $this->assertContains("database/seeders/images/categories/$key.webp", $files);
        }
    }

    public function test_seeder_attaches_a_photo_to_every_template_product_and_category_and_clones_share_them(): void
    {
        Storage::fake('public');
        app(TemplateStoreSeeder::class)->run();
        $t = Store::where('is_template', true)->firstOrFail();

        $products = Product::withoutGlobalScopes()->where('store_id', $t->id)->with(['images' => fn ($q) => $q->withoutGlobalScopes()])->get();
        $this->assertCount(36, $products);
        foreach ($products as $p) {
            $this->assertStringContainsString('template/products/photo-', $p->images->first()->path_lg, $p->name);
        }
        $this->assertSame(0, Category::withoutGlobalScopes()->where('store_id', $t->id)->whereNull('image_path')->count());

        config(['store.mode' => 'demo']);
        $this->reloadRoutes();
        $clone = app(DemoStoreCloner::class)->clone($t, null)['store'];
        $images = ProductImage::withoutGlobalScopes()->where('store_id', $clone->id)->get();
        $this->assertCount(36, $images);
        foreach ($images as $i) {
            foreach (['sm', 'md', 'lg'] as $size) {
                Storage::disk('public')->assertExists($i->{"path_$size"});
            }
        }
        $html = $this->get("/s/{$clone->ref_code}")->assertOk()->getContent();
        $this->assertStringContainsString(Storage::disk('public')->url($images->first()->path_sm), $html);
        $this->assertStringContainsString('cat-index__img', $html);
    }

    public function test_credits_page_lists_every_photo(): void
    {
        $s = $this->inDemoStore();
        $res = $this->get("/s/{$s->ref_code}/credits")->assertOk();
        foreach ($this->credits() as $c) {
            $res->assertSee($c['source'], false)->assertSee($c['author']);
        }
        $this->get("/s/{$s->ref_code}")->assertSee(__('pages.credits_link'));
    }

    public function test_refresh_command_touches_only_the_template_and_is_idempotent(): void
    {
        $clone = $this->inDemoStore(); // template seeded with placeholders, then cloned
        $t = Store::where('is_template', true)->firstOrFail();
        $before = ProductImage::withoutGlobalScopes()->where('store_id', $clone->id)->orderBy('id')->pluck('path_lg')->all();

        $this->artisan('demo:refresh-template-images')->assertSuccessful();
        $first = ProductImage::withoutGlobalScopes()->where('store_id', $t->id)->orderBy('product_id')->pluck('path_lg')->all();
        $this->artisan('demo:refresh-template-images')->assertSuccessful();
        $second = ProductImage::withoutGlobalScopes()->where('store_id', $t->id)->orderBy('product_id')->pluck('path_lg')->all();

        $this->assertCount(36, $first);
        $this->assertSame($first, $second);
        $this->assertSame(36, ProductImage::withoutGlobalScopes()->where('store_id', $t->id)->count());
        $this->assertTrue(collect($first)->every(fn ($p) => str_contains($p, 'photo-')));
        $this->assertSame(0, Category::withoutGlobalScopes()->where('store_id', $t->id)->whereNull('image_path')->count());
        // the earlier clone keeps its own rows and files
        $this->assertSame($before, ProductImage::withoutGlobalScopes()->where('store_id', $clone->id)->orderBy('id')->pluck('path_lg')->all());
        $this->assertSame(0, Category::withoutGlobalScopes()->where('store_id', $clone->id)->whereNotNull('image_path')->count());
    }
}
