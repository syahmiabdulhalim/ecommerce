<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_in_stock_featured_products_and_sections(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        $chicken = Product::where('name', 'Chicken 1kg (Sample)')->first();
        ProductVariant::where('product_id', $chicken->id)->update(['stock' => 0]);

        $html = $this->get("/s/{$store->ref_code}")->assertOk()->getContent();

        $this->assertStringContainsString('Rice 5kg (Sample)', $html);
        $this->assertStringNotContainsString('Chicken 1kg (Sample)', $html); // featured but out of stock
        $this->assertStringNotContainsString('Millet 1kg (Sample)', $html); // in stock but not featured
        $this->assertStringContainsString('Rice &amp; Grains', $html);
        $this->assertStringContainsString(__('store.category_empty_ask_whatsapp'), $html); // Baby Care is empty
        $this->assertStringContainsString(__('store.how_to_order_title'), $html);
        $this->assertStringContainsString(__('store.trust_title'), $html);
        $this->assertStringNotContainsStringIgnoringCase('carousel', $html);
        $this->assertStringNotContainsStringIgnoringCase('swiper', $html);
    }
}
