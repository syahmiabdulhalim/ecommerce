<?php

namespace Tests\Feature\Checkout;

use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class CheckoutTestCase extends TestCase
{
    use RefreshDatabase;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = $this->inDemoStore();
    }

    protected function url(string $path = ''): string
    {
        return "/s/{$this->store->ref_code}/$path";
    }

    protected function variant()
    {
        return Product::where('store_id', $this->store->id)->where('slug', 'rice-5kg-sample')->first()->variants()->first();
    }

    protected function payload(array $over = []): array
    {
        return array_replace([
            'lines' => [['variant_id' => $this->variant()->id, 'qty' => 3]],
            'zone_id' => ShippingZone::where('store_id', $this->store->id)->where('type', 'delivery')->orderBy('sort')->first()->id,
            'buyer_name' => 'Awa Jallow',
            'buyer_phone' => '701 2345',
            'address' => 'Kairaba Avenue',
            'payment_method_key' => 'wave',
            'idempotency_key' => (string) Str::uuid(),
        ], $over);
    }

    protected function place(array $over = [])
    {
        return $this->postJson($this->url('checkout'), $this->payload($over));
    }
}
