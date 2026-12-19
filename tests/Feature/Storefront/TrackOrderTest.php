<?php

namespace Tests\Feature\Storefront;

use App\Models\Order;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrackOrderTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $over = []): Order
    {
        $o = Order::create($over + [
            'number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'shipped', 'buyer_name' => 'Awa', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => ['eta_text' => 'Arrives in 2 days', 'address' => '12 Secret Lane', 'type' => 'delivery'],
            'subtotal_minor' => 123456, 'shipping_minor' => 0, 'total_minor' => 123456, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
            'tracking_company' => 'FastRider', 'tracking_number' => 'TRK998',
        ]);
        $o->items()->create(['product_name' => 'Rice 5kg', 'variant_name' => 'Default', 'unit_price_minor' => 123456, 'qty' => 3, 'line_total_minor' => 370368]);

        return $o;
    }

    private function setup_(): array
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);

        return [$store, "/s/{$store->ref_code}/track"];
    }

    public function test_track_with_number_and_phone_in_any_format(): void
    {
        [, $url] = $this->setup_();
        $o = $this->order();
        $this->get($url)->assertOk()->assertSee(__('orders.track_title'));
        foreach (['7012345', '+220 701 2345', '00220-701-2345'] as $phone) {
            $this->post($url, ['number' => $o->number, 'phone' => $phone])->assertOk()
                ->assertSee(__('orders.status.shipped'))->assertSee('Arrives in 2 days')->assertSee('FastRider')->assertSee('TRK998')
                ->assertSee('Rice 5kg')->assertSee('3');
        }
    }

    public function test_wrong_phone_gives_generic_not_found(): void
    {
        [, $url] = $this->setup_();
        $o = $this->order();
        $wrongPhone = $this->post($url, ['number' => $o->number, 'phone' => '7099999'])->assertOk()->assertSee(__('orders.track_not_found'))->getContent();
        $wrongNumber = $this->post($url, ['number' => 'ORD-NOPE', 'phone' => '7012345'])->assertOk()->assertSee(__('orders.track_not_found'))->getContent();
        $this->assertStringNotContainsString('TRK998', $wrongPhone.$wrongNumber);
    }

    public function test_track_hides_address_and_phone(): void
    {
        [, $url] = $this->setup_();
        $o = $this->order();
        $html = $this->post($url, ['number' => $o->number, 'phone' => '7012345'])->assertOk()->getContent();
        foreach (['12 Secret Lane', '7012345', '+2207012345', '1,234', '3,703', 'Awa'] as $s) {
            $this->assertStringNotContainsString($s, $html);
        }
    }

    public function test_track_rate_limited(): void
    {
        [, $url] = $this->setup_();
        for ($i = 0; $i < 10; $i++) {
            $this->post($url, ['number' => 'X', 'phone' => '1'])->assertOk();
        }
        $this->post($url, ['number' => 'X', 'phone' => '1'])->assertStatus(429);
    }

    public function test_order_from_other_store_not_found(): void
    {
        [, $url] = $this->setup_();
        $o = $this->order();
        $other = $this->inDemoStore('other');
        $this->post("/s/{$other->ref_code}/track", ['number' => $o->number, 'phone' => '7012345'])->assertOk()->assertSee(__('orders.track_not_found'));
    }

    public function test_track_validates_input(): void
    {
        [, $url] = $this->setup_();
        $this->post($url, [])->assertSessionHasErrors(['number', 'phone']);
        $this->post($url, ['number' => str_repeat('A', 21), 'phone' => str_repeat('7', 31)])->assertSessionHasErrors(['number', 'phone']);
        $this->post($url, ['number' => ['x'], 'phone' => ['y']])->assertSessionHasErrors(['number', 'phone']);
    }
}
