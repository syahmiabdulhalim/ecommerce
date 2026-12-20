<?php

namespace Tests\Feature;

use App\Demo\DemoStoreCloner;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Services\WhatsApp;
use App\Support\CurrentStore;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The landing's Try an order, tour and FAQ; the preview endpoint behind Try an order. */
class DemoLandingTest extends TestCase
{
    use RefreshDatabase;

    private Store $template;

    protected function setUp(): void
    {
        parent::setUp();
        config(['store.mode' => 'demo']);
        $this->reloadRoutes();
        Storage::fake('public');
        app(TemplateStoreSeeder::class)->withImageSize(240)->run();
        $this->template = Store::where('ref_code', config('store.demo.template_ref'))->firstOrFail();
    }

    private function variant(string $name): ProductVariant
    {
        return Product::withoutGlobalScopes()->where('store_id', $this->template->id)->where('name', $name)->firstOrFail()->variants()->withoutGlobalScopes()->firstOrFail();
    }

    public function test_landing_shows_template_samples_tour_and_faq_without_pricing(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['Rice 5kg (Sample)', 'Sugar 1kg (Sample)'] as $name) {
            $this->assertStringContainsString($name, $html);
        }
        foreach (['shop', 'order', 'manage'] as $k) {
            $this->assertStringContainsString('role="tab" id="tab-'.$k.'"', $html);
            $this->assertStringContainsString('id="panel-'.$k.'"', $html);
        }
        $this->assertSame(5, substr_count($html, '<details class="faq__item">'));
        $this->assertStringContainsString('24 hours', $html);
        // §30 internal price ladder never reaches the page
        foreach (['US$', 'RM', '/month', '/bulan', 'setup', 'Care plan', 'per month'] as $word) {
            $this->assertStringNotContainsString($word, $html);
        }
        $this->assertSame(1, Store::count()); // still read-only
    }

    public function test_preview_returns_the_real_whatsapp_text_and_total(): void
    {
        $rice = $this->variant('Rice 5kg (Sample)');
        $r = $this->postJson('/demo/preview', ['lines' => [['id' => $rice->id, 'qty' => 2]]])->assertOk();

        // the same builder an order uses, on the same figures
        app(CurrentStore::class)->set($this->template);
        $fee = (int) ShippingZone::active()->where('type', 'delivery')->first()->fee_minor;
        $order = (new Order)->forceFill([
            'number' => __('store.demo_try_number'), 'buyer_name' => __('store.demo_try_buyer'), 'buyer_phone' => '+220 000 0000',
            'subtotal_minor' => 85000, 'shipping_minor' => $fee, 'total_minor' => 85000 + $fee,
            'shipping_snapshot' => ['zone_name' => ShippingZone::active()->where('type', 'delivery')->first()->name], 'payment_method_key' => 'cod',
        ])->setRelation('items', collect([(new OrderItem)->forceFill(['product_name' => 'Rice 5kg (Sample)', 'variant_name' => 'Default', 'qty' => 2, 'unit_price_minor' => 42500])]));

        $r->assertJsonPath('message', WhatsApp::orderMessage($order));
        $this->assertStringContainsString('- Rice 5kg (Sample): 2 x GMD 425', $r->json('message'));
        $this->assertStringStartsWith('GMD', $r->json('total_text'));
        $this->assertSame(0, Order::withoutGlobalScopes()->count()); // nothing saved
    }

    public function test_preview_rejects_bad_input(): void
    {
        $rice = $this->variant('Rice 5kg (Sample)');
        $other = Product::withoutGlobalScopes()->where('store_id', $this->template->id)->where('name', 'Millet 1kg (Sample)')->first()->variants()->withoutGlobalScopes()->first();

        $bad = [
            [[], 'lines'],
            [['lines' => []], 'lines'],
            [['lines' => [['id' => $other->id, 'qty' => 1]]], 'lines.0.id'],            // not a landing sample
            [['lines' => [['id' => 999999, 'qty' => 1]]], 'lines.0.id'],
            [['lines' => [['id' => $rice->id, 'qty' => 0]]], 'lines.0.qty'],
            [['lines' => [['id' => $rice->id, 'qty' => 100]]], 'lines.0.qty'],
            [['lines' => [['id' => $rice->id, 'qty' => 1.5]]], 'lines.0.qty'],
            [['lines' => [['id' => $rice->id, 'qty' => 1], ['id' => $rice->id, 'qty' => 1]]], 'lines.0.id'],
            [['lines' => [['id' => $rice->id, 'qty' => 1, 'price' => 1]]], 'lines.0'],    // unknown key in a line
            [['lines' => [['id' => $rice->id, 'qty' => 1]], 'zone' => 1], 'lines'],      // unknown top-level key
            [['lines' => array_fill(0, 5, ['id' => $rice->id, 'qty' => 1])], 'lines'],  // more lines than samples
        ];
        foreach ($bad as [$body, $field]) {
            $this->postJson('/demo/preview', $body)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertSame(1, Store::count());
    }

    public function test_preview_ignores_a_shop_other_than_the_template(): void
    {
        $clone = app(DemoStoreCloner::class)->clone($this->template, null)['store'];
        $cloneRice = Product::withoutGlobalScopes()->where('store_id', $clone->id)->where('name', 'Rice 5kg (Sample)')->first()->variants()->withoutGlobalScopes()->first();
        $this->postJson('/demo/preview', ['lines' => [['id' => $cloneRice->id, 'qty' => 1]]])->assertUnprocessable()->assertJsonValidationErrors('lines.0.id');
    }
}
