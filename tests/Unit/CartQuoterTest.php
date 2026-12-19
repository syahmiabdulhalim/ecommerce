<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Models\StoreSettings;
use App\Services\CartQuoter;
use App\Services\Pricing;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartQuoterTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private function shop(array $settings = []): void
    {
        $this->store = Store::factory()->create();
        StoreSettings::factory()->create(['store_id' => $this->store->id] + $settings);
        app(CurrentStore::class)->set($this->store);
    }

    private function variant(int $price = 20000, array $product = [], array $variant = []): ProductVariant
    {
        $p = Product::factory()->create(['price_minor' => $price] + $product);
        $p->variants()->first()->update($variant);

        return $p->variants()->first();
    }

    private function quote(array $lines, ?int $zone = null)
    {
        return app(CartQuoter::class)->quote($lines, $zone);
    }

    public function test_subtotal_uses_pricing(): void
    {
        $this->shop();
        $v = $this->variant(20000, ['sale_price_minor' => 15000]);
        $q = $this->quote([['variant_id' => $v->id, 'qty' => 2]]);
        $this->assertSame(Pricing::unitPrice($v->fresh('product')) * 2, $q->subtotalMinor);
        $this->assertSame(30000, $q->subtotalMinor);
        $this->assertSame('GMD 300', $q->toArray()['subtotal_text']);
    }

    public function test_min_order_remaining(): void
    {
        $this->shop(['min_order_minor' => 100000]);
        $v = $this->variant(30000);
        $q = $this->quote([['variant_id' => $v->id, 'qty' => 2]]);
        $this->assertSame(40000, $q->minOrderRemainingMinor);
        $this->assertFalse($q->canCheckout);
        $this->assertTrue($this->quote([['variant_id' => $v->id, 'qty' => 4]])->canCheckout);
    }

    public function test_free_delivery_remaining(): void
    {
        $this->shop(['free_delivery_threshold_minor' => 100000]);
        $v = $this->variant(30000);
        $this->assertSame(70000, $this->quote([['variant_id' => $v->id, 'qty' => 1]])->freeDeliveryRemainingMinor);
        $this->assertSame(0, $this->quote([['variant_id' => $v->id, 'qty' => 4]])->freeDeliveryRemainingMinor);
    }

    public function test_free_delivery_remaining_null_without_threshold(): void
    {
        $this->shop();
        $v = $this->variant();
        $this->assertNull($this->quote([['variant_id' => $v->id, 'qty' => 1]])->freeDeliveryRemainingMinor);
    }

    public function test_archived_or_deleted_variant_marked_unavailable(): void
    {
        $this->shop();
        $archived = $this->variant(10000, ['status' => 'archived']);
        $deleted = $this->variant(10000);
        $id = $deleted->id;
        $deleted->delete();
        $q = $this->quote([['variant_id' => $archived->id, 'qty' => 1], ['variant_id' => $id, 'qty' => 1]]);
        $this->assertFalse($q->lines[0]->available);
        $this->assertFalse($q->lines[1]->available);
        $this->assertSame(0, $q->subtotalMinor);
        $this->assertFalse($q->canCheckout);
    }

    public function test_qty_over_stock_clamped_with_reason(): void
    {
        $this->shop();
        $v = $this->variant(10000, [], ['stock' => 3]);
        $l = $this->quote([['variant_id' => $v->id, 'qty' => 9]])->lines[0];
        $this->assertSame(3, $l->qty);
        $this->assertSame(3, $l->maxQty);
        $this->assertSame(30000, $l->lineTotalMinor);
        $this->assertSame(__('cart.qty_clamped', ['max' => 3]), $l->unavailableReason);
        $this->assertTrue($l->available);
    }

    public function test_preorder_not_clamped_to_zero_stock(): void
    {
        $this->shop();
        $v = $this->variant(10000, ['allow_preorder' => true], ['stock' => 0]);
        $this->assertSame(5, $this->quote([['variant_id' => $v->id, 'qty' => 5]])->lines[0]->qty);
    }

    public function test_price_changed_flag_when_seen_price_differs(): void
    {
        $this->shop();
        $v = $this->variant(10000);
        $same = $this->quote([['variant_id' => $v->id, 'qty' => 1, 'seen_unit_price_minor' => 10000]]);
        $this->assertFalse($same->hasPriceChanges);
        $diff = $this->quote([['variant_id' => $v->id, 'qty' => 1, 'seen_unit_price_minor' => 9000]]);
        $this->assertTrue($diff->lines[0]->priceChanged);
        $this->assertTrue($diff->hasPriceChanges);
        $this->assertFalse($this->quote([['variant_id' => $v->id, 'qty' => 1]])->hasPriceChanges);
    }

    public function test_unknown_variant_from_other_store_unavailable(): void
    {
        $other = Product::factory()->create();
        $otherVariant = $other->variants()->first();
        $this->shop();
        $q = $this->quote([['variant_id' => $otherVariant->id, 'qty' => 1]]);
        $this->assertFalse($q->lines[0]->available);
        $this->assertNull($q->lines[0]->productName);
    }

    public function test_shipping_null_until_zone_chosen(): void
    {
        $this->shop();
        $v = $this->variant(10000);
        $q = $this->quote([['variant_id' => $v->id, 'qty' => 1]]);
        $this->assertNull($q->shipping);
        $this->assertSame(10000, $q->totalMinor);
        $this->assertSame(__('checkout.choose_area_for_shipping'), $q->toArray()['shipping_text']);

        $zone = ShippingZone::factory()->create(['fee_minor' => 5000]);
        $q = $this->quote([['variant_id' => $v->id, 'qty' => 1]], $zone->id);
        $this->assertSame(15000, $q->totalMinor);
        $this->assertSame('GMD 50', $q->toArray()['shipping_text']);
    }

    public function test_weight_feeds_shipping(): void
    {
        $this->shop();
        $v = $this->variant(10000, ['weight_grams' => 600]);
        $zone = ShippingZone::factory()->create(['fee_minor' => 1000, 'per_kg_minor' => 500]);
        // 2 x 600g = 1200g -> 2 kg
        $this->assertSame(2000, $this->quote([['variant_id' => $v->id, 'qty' => 2]], $zone->id)->shipping->feeMinor);
    }
}
