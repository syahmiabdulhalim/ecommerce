<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function search($store, string $qs): \Illuminate\Testing\TestResponse
    {
        return $this->get("/s/{$store->ref_code}/search?$qs");
    }

    public function test_search_rice_excludes_unrelated(): void
    {
        $store = $this->inDemoStore();
        $this->search($store, 'q=rice')->assertOk()->assertSee('Rice 5kg (Sample)')->assertDontSee('Shower Gel 500ml (Sample)');
    }

    public function test_name_match_ranks_before_description_match(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        Product::where('name', 'Salt 1kg (Sample)')->update(['short_description' => 'Great with rice']);
        $html = $this->search($store, 'q=rice')->getContent();
        $this->assertLessThan(strpos($html, 'Salt 1kg (Sample)'), strpos($html, 'Rice 5kg (Sample)'));
    }

    public function test_shows_result_count(): void
    {
        $store = $this->inDemoStore();
        $this->search($store, 'q=rice')->assertSee(trans_choice('store.results_count', 2, ['count' => 2]));
    }

    public function test_filters_price_range_and_in_stock(): void
    {
        $store = $this->inDemoStore();
        $r = $this->search($store, 'min=40&max=50')->assertOk(); // GMD 40..50
        $r->assertSee('Spaghetti 500g (Sample)')->assertSee('Onions 1kg (Sample)')->assertDontSee('Rice 5kg (Sample)');
        $this->search($store, 'min=40&max=50&in_stock=1')->assertDontSee('Spaghetti 500g (Sample)')->assertSee('Onions 1kg (Sample)');
    }

    public function test_sort_price_asc(): void
    {
        $store = $this->inDemoStore();
        $html = $this->search($store, 'sort=price_asc')->getContent();
        $this->assertLessThan(strpos($html, 'Salt 1kg (Sample)'), strpos($html, 'Bottled Water 1.5L (Sample)'));
        $html = $this->search($store, 'sort=price_desc')->getContent();
        $this->assertLessThan(strpos($html, 'Rice 5kg (Sample)'), strpos($html, 'Rice 25kg (Sample)'));
    }

    public function test_no_results_has_suggestion_and_clear_filters_link(): void
    {
        $store = $this->inDemoStore();
        $this->search($store, 'q=zzzzqq&max=10')->assertOk()
            ->assertSee(__('store.no_results_suggestion'))
            ->assertSee(__('store.clear_filters'))
            ->assertSee('href="'.url("/s/{$store->ref_code}/search").'"', false);
    }

    public function test_draft_and_archived_hidden(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        Product::where('name', 'Rice 5kg (Sample)')->update(['status' => 'draft']);
        Product::where('name', 'Rice 25kg (Sample)')->update(['status' => 'archived']);
        $this->search($store, 'q=rice')->assertDontSee('Rice 5kg (Sample)')->assertDontSee('Rice 25kg (Sample)');
        $this->get("/s/{$store->ref_code}/p/rice-5kg-sample")->assertNotFound();
    }

    public function test_category_page_lists_products_and_empty_category_has_next_action(): void
    {
        $store = $this->inDemoStore();
        $this->get("/s/{$store->ref_code}/c/rice-grains")->assertOk()->assertSee('Millet 1kg (Sample)')->assertDontSee('Shower Gel');
        $this->get("/s/{$store->ref_code}/c/baby-care")->assertOk()->assertSee(__('store.category_empty_ask_whatsapp'));
        $this->get("/s/{$store->ref_code}/c/nope")->assertNotFound()->assertSee(__('store.back_home'));
    }

    public function test_null_description_name_match_outranks_description_only_match(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        Product::where('name', 'Rice 5kg (Sample)')->update(['short_description' => null]);
        Product::where('name', 'Salt 1kg (Sample)')->update(['short_description' => 'Great with rice']);
        $html = $this->search($store, 'q=rice')->getContent();
        $this->assertLessThan(strpos($html, 'Salt 1kg (Sample)'), strpos($html, 'Rice 5kg (Sample)'));
    }

    public function test_price_filter_and_sort_use_displayed_price(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        // Sale: base 60 shown as 45. Variant-priced: Sunflower Oil shows its 1L price 140 (base 140).
        Product::where('name', 'Salt 1kg (Sample)')->update(['price_minor' => 6000, 'sale_price_minor' => 4500]);
        $this->search($store, 'min=44&max=46')->assertSee('Salt 1kg (Sample)');
        $this->search($store, 'min=47&max=60')->assertDontSee('Salt 1kg (Sample)');
        $html = $this->search($store, 'min=44&max=50&sort=price_asc')->getContent();
        $this->assertLessThan(strpos($html, 'Onions 1kg (Sample)'), strpos($html, 'Salt 1kg (Sample)'));
        $variant = \App\Models\ProductVariant::whereHas('product', fn ($p) => $p->where('name', 'Rice 25kg (Sample)'))->first();
        $variant->update(['price_minor' => 10000]);
        $this->search($store, 'q=rice&max=150')->assertSee('Rice 25kg (Sample)')->assertDontSee('Rice 5kg (Sample)');
    }

    public function test_array_query_params_do_not_error(): void
    {
        $store = $this->inDemoStore();
        $this->search($store, 'q[]=x&category[]=y')->assertOk();
    }
}
