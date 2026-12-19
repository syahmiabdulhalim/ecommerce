<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_og_tags_and_json_ld(): void
    {
        $store = $this->inDemoStore();
        $html = $this->get("/s/{$store->ref_code}/p/rice-5kg-sample")->getContent();
        $this->assertStringContainsString('<meta property="og:title" content="Rice 5kg (Sample)', $html);
        $this->assertStringContainsString('<meta property="og:description"', $html);
        $this->assertMatchesRegularExpression('#<meta property="og:image" content="http://[^"]+/storage/[^"]+\.webp"#', $html);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $ld = json_decode($m[1], true);
        $this->assertSame('Product', $ld['@type']);
        $this->assertSame('425.00', $ld['offers']['price']);
        $this->assertSame('GMD', $ld['offers']['priceCurrency']);
        $this->assertArrayNotHasKey('sku', $ld);
    }

    public function test_home_has_local_business_json_ld(): void
    {
        $store = $this->inDemoStore();
        $html = $this->get("/s/{$store->ref_code}")->getContent();
        $this->assertStringContainsString('"@type":"LocalBusiness"', $html);
    }

    public function test_sitemap_lists_only_current_store_active_products(): void
    {
        $a = $this->inDemoStore();
        $b = app(\App\Demo\DemoStoreCloner::class)->clone(\App\Models\Store::where('is_template', true)->first(), null)['store'];
        app(CurrentStore::class)->set($a);
        Product::where('slug', 'millet-1kg-sample')->update(['status' => 'draft']);
        $xml = $this->get("/s/{$a->ref_code}/sitemap.xml")->assertOk()->getContent();
        $this->assertStringContainsString("/s/{$a->ref_code}/p/rice-5kg-sample", $xml);
        $this->assertStringNotContainsString('millet-1kg-sample', $xml);
        $this->assertStringNotContainsString("/s/{$b->ref_code}/", $xml);
    }

    public function test_demo_robots_disallows_all_and_pages_are_noindex(): void
    {
        $store = $this->inDemoStore();
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false);
        $this->get("/s/{$store->ref_code}")->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_client_robots_allows_and_points_to_sitemap(): void
    {
        config(['store.mode' => 'client']);
        $this->reloadRoutes();
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'), false)->assertDontSee('Disallow: /', false);
    }
}
