<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\StoreSettings;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    private function page($store, string $slug = 'rice-5kg-sample')
    {
        return $this->get("/s/{$store->ref_code}/p/$slug");
    }

    public function test_price_same_on_card_and_detail(): void
    {
        $store = $this->inDemoStore();
        $price = Money::format(42500, $store->settings);
        $this->assertSame('GMD 425', $price);
        $this->get("/s/{$store->ref_code}/search?q=rice")->assertSee($price);
        $this->page($store)->assertSee($price);
        // sale price: the same string on both pages
        $sale = Money::format(5000, $store->settings);
        $this->get("/s/{$store->ref_code}/search?q=sugar")->assertSee($sale);
        $this->page($store, 'sugar-1kg-sample')->assertSee($sale);
    }

    public function test_shows_shipping_payment_returns_near_buy_button(): void
    {
        $store = $this->inDemoStore();
        $this->page($store)->assertOk()
            ->assertSee(__('store.delivery_from', ['price' => 'GMD 50']))
            ->assertSee('Cash on delivery')->assertSee('Wave')->assertSee('Bank transfer')
            ->assertSee('Tell us within 24 hours');
    }

    public function test_sku_never_rendered(): void
    {
        $store = $this->inDemoStore();
        $this->page($store)->assertDontSee('SMP-001');
        $this->get("/s/{$store->ref_code}/search?q=rice")->assertDontSee('SMP-001');
    }

    public function test_share_on_whatsapp_link_has_product_url(): void
    {
        $store = $this->inDemoStore();
        $url = url("/s/{$store->ref_code}/p/rice-5kg-sample");
        $this->page($store)->assertSee('https://wa.me/?text='.rawurlencode(__('store.share_text', ['name' => 'Rice 5kg (Sample)', 'url' => $url])), false);
    }

    public function test_ask_on_whatsapp_prefills_product_variant_price(): void
    {
        $store = $this->inDemoStore();
        StoreSettings::where('store_id', $store->id)->update(['whatsapp_number' => '+2207012345']);
        $text = __('store.ask_text', ['name' => 'Sunflower Oil (Sample)', 'variant' => '1L', 'price' => 'GMD 140', 'url' => url("/s/{$store->ref_code}/p/sunflower-oil-sample")]);
        $this->page($store, 'sunflower-oil-sample')->assertSee('https://wa.me/2207012345?text='.rawurlencode($text), false);
    }

    public function test_whatsapp_without_number_demo_panel(): void
    {
        $store = $this->inDemoStore();
        $this->page($store)->assertSee(__('store.whatsapp_set_number_demo'))->assertSee(url("/s/{$store->ref_code}/admin"), false);
    }

    public function test_out_of_stock_variant_disabled(): void
    {
        $store = $this->inDemoStore();
        $html = $this->page($store, 'sunflower-oil-sample')->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*data-variant-id="\d+"[^>]*disabled/', $html);
        $this->assertStringContainsString('data-variant-id=', $html);
        $this->page($store, 'spaghetti-500g-sample')->assertSee(__('store.out_of_stock'));
    }

    public function test_rating_block_absent_without_reviews(): void
    {
        $store = $this->inDemoStore();
        $this->page($store)->assertDontSee('ratingValue', false)->assertDontSee('★');
    }

    public function test_unknown_slug_404_has_search_and_home(): void
    {
        $store = $this->inDemoStore();
        $this->page($store, 'nope')->assertNotFound()->assertSee('name="q"', false)->assertSee(__('store.back_home'));
    }

    public function test_other_store_product_slug_404(): void
    {
        $a = $this->inDemoStore();
        $b = app(\App\Demo\DemoStoreCloner::class)->clone(\App\Models\Store::where('is_template', true)->first(), null)['store'];
        app(CurrentStore::class)->set($a);
        Product::where('slug', 'rice-5kg-sample')->update(['slug' => 'only-in-a']);
        $this->page($a, 'only-in-a')->assertOk();
        $this->page($b, 'only-in-a')->assertNotFound();
    }
}
