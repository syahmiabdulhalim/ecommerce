<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_endpoint_validates_input(): void
    {
        $store = $this->inDemoStore();
        $url = "/s/{$store->ref_code}/cart/quote";
        $v = Product::where('store_id', $store->id)->where('slug', 'rice-5kg-sample')->first()->variants()->first();

        $this->postJson($url, ['lines' => [['variant_id' => $v->id, 'qty' => 0]]])->assertStatus(422);
        $this->postJson($url, ['lines' => [['variant_id' => $v->id, 'qty' => 100]]])->assertStatus(422);
        $this->postJson($url, ['lines' => [['variant_id' => 'x', 'qty' => 1]]])->assertStatus(422);
        $this->postJson($url, ['lines' => array_fill(0, 51, ['variant_id' => $v->id, 'qty' => 1])])->assertStatus(422);
        $this->postJson($url, [])->assertStatus(422);
    }

    public function test_quote_endpoint_returns_formatted_quote_and_unknown_id_is_unavailable(): void
    {
        $store = $this->inDemoStore();
        $v = Product::where('store_id', $store->id)->where('slug', 'rice-5kg-sample')->first()->variants()->first();

        $r = $this->postJson("/s/{$store->ref_code}/cart/quote", ['lines' => [
            ['variant_id' => $v->id, 'qty' => 2], ['variant_id' => 999999, 'qty' => 1],
        ]])->assertOk();
        $r->assertJsonPath('subtotal_text', 'GMD 850')
            ->assertJsonPath('lines.0.available', true)
            ->assertJsonPath('lines.1.available', false)
            ->assertJsonPath('shipping', null)
            ->assertJsonPath('shipping_text', __('checkout.choose_area_for_shipping'));
    }

    public function test_cart_page_renders_with_localstorage_key(): void
    {
        $store = $this->inDemoStore();
        $this->get("/s/{$store->ref_code}/cart")->assertOk()
            ->assertSee('data-island="cart-page"', false)
            ->assertSee('data-cart-key="cart:'.$store->ref_code.'"', false)
            ->assertSee('name="csrf-token"', false);
    }
}
