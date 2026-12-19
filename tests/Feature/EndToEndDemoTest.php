<?php

namespace Tests\Feature;

use App\Demo\DemoStoreCloner;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Models\User;
use App\Services\WhatsApp;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EndToEndDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_prospect_journey_from_demo_start_to_tracking_and_platform(): void
    {
        config(['store.mode' => 'demo']);
        $this->reloadRoutes();
        Storage::fake('public');
        app(TemplateStoreSeeder::class)->withImageSize(240)->run();

        // Start demo with a prospect tag.
        $this->post('/demo/start', ['p' => 'test'])->assertRedirect();
        $store = Store::where('prospect_tag', 'test')->firstOrFail();
        $base = "/s/{$store->ref_code}";

        // Browse: home, search, product.
        $this->get($base)->assertOk();
        $this->get("$base/search?q=rice")->assertOk()->assertSee('Rice 5kg (Sample)');
        $this->get("$base/p/rice-5kg-sample")->assertOk()->assertSee('Rice 5kg (Sample)');

        // Cart quote, then checkout with idempotency key.
        $variant = Product::withoutGlobalScopes()->where('store_id', $store->id)->where('slug', 'rice-5kg-sample')->firstOrFail()->variants()->withoutGlobalScopes()->firstOrFail();
        $startStock = $variant->stock;
        $lines = [['variant_id' => $variant->id, 'qty' => 3]];
        $this->postJson("$base/cart/quote", ['lines' => $lines])->assertOk()->assertJsonPath('lines.0.available', true);

        $placed = $this->postJson("$base/checkout", [
            'lines' => $lines,
            'zone_id' => ShippingZone::withoutGlobalScopes()->where('store_id', $store->id)->where('type', 'delivery')->orderBy('sort')->firstOrFail()->id,
            'buyer_name' => 'Awa Jallow', 'buyer_phone' => '701 2345', 'address' => 'Kairaba Avenue',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $order = Order::withoutGlobalScopes()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame('pending_payment', $order->status);
        $this->get($placed->json('redirect_url'))->assertOk()->assertSee($order->number);

        // Demo WhatsApp number -> wa.me redirect.
        $signed = URL::signedRoute('store.demo.whatsapp', ['number' => $order->number, 'ref' => $store->ref_code]);
        $this->post($signed, ['whatsapp_number' => '701 2345'])
            ->assertRedirect(WhatsApp::link('+2207012345', WhatsApp::orderMessage($order)));

        // Admin (logged in by demo start): order listed, confirm deducts stock, ship with tracking.
        $this->get("$base/admin/orders")->assertOk()->assertInertia(fn (Assert $p) => $p->has('orders.data', 1));
        $this->post("$base/admin/orders/{$order->id}/confirm")->assertSessionHasNoErrors();
        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame($startStock - 3, ProductVariant::withoutGlobalScopes()->findOrFail($variant->id)->stock);
        $this->patch("$base/admin/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHasNoErrors();
        $this->put("$base/admin/orders/{$order->id}/tracking", ['tracking_company' => 'FastRider', 'tracking_number' => 'TRK998'])->assertSessionHasNoErrors();
        $this->assertSame('shipped', $order->fresh()->status);

        // Track Order shows tracking.
        $this->post("$base/track", ['number' => $order->number, 'phone' => '7012345'])->assertOk()
            ->assertSee(__('orders.status.shipped'))->assertSee('FastRider')->assertSee('TRK998');

        // Platform shows 1 order for tag "test".
        $platform = User::factory()->create(['role' => 'platform', 'store_id' => null]);
        $this->actingAs($platform)->get('/platform')->assertOk()->assertSee('test: 1')->assertSee("<td>1</td>", false);

        // A second demo store cannot see the order.
        $other = app(DemoStoreCloner::class)->clone(Store::where('is_template', true)->firstOrFail(), null);
        $otherBase = "/s/{$other['store']->ref_code}";
        $this->actingAs($other['owner'])->get("$otherBase/admin/orders")->assertOk()->assertInertia(fn (Assert $p) => $p->has('orders.data', 0));
        $this->get("$otherBase/admin/orders/{$order->id}")->assertNotFound();
        $this->post("$otherBase/track", ['number' => $order->number, 'phone' => '7012345'])->assertOk()
            ->assertSee(__('orders.track_not_found'))->assertDontSee('TRK998');
    }
}
