<?php

namespace Tests\Unit;

use App\Models\ShippingZone;
use App\Models\StoreSettings;
use App\Services\ShippingQuoter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingQuoterTest extends TestCase
{
    use RefreshDatabase;

    private function quote(array $zone, int $subtotal = 50000, int $grams = 0, ?int $threshold = null)
    {
        $z = ShippingZone::factory()->create($zone);
        $s = StoreSettings::factory()->create(['store_id' => $z->store_id, 'free_delivery_threshold_minor' => $threshold]);

        return (new ShippingQuoter)->quote($z, $subtotal, $grams, $s);
    }

    public function test_flat_fee(): void
    {
        $q = $this->quote(['fee_minor' => 10000, 'eta_text' => 'Same day', 'cutoff_time' => '14:00:00']);
        $this->assertSame(10000, $q->feeMinor);
        $this->assertFalse($q->isFree);
        $this->assertSame('Same day', $q->etaText);
        $this->assertSame('14:00:00', $q->cutoffTime);
    }

    public function test_free_above_threshold(): void
    {
        $q = $this->quote(['fee_minor' => 10000], 100000, 0, 100000);
        $this->assertSame(0, $q->feeMinor);
        $this->assertTrue($q->isFree);
    }

    public function test_threshold_null_never_free(): void
    {
        $q = $this->quote(['fee_minor' => 10000], 99999999);
        $this->assertSame(10000, $q->feeMinor);
        $this->assertFalse($q->isFree);
    }

    public function test_per_kg_rounds_up(): void
    {
        $q = $this->quote(['fee_minor' => 10000, 'per_kg_minor' => 2000], 50000, 2100);
        $this->assertSame(16000, $q->feeMinor);
    }

    public function test_pickup_is_free(): void
    {
        $q = $this->quote(['type' => 'pickup', 'fee_minor' => 5000, 'per_kg_minor' => 2000], 50000, 3000);
        $this->assertSame(0, $q->feeMinor);
    }

    public function test_inactive_zone_not_listed(): void
    {
        $a = ShippingZone::factory()->create(['sort' => 2]);
        $b = ShippingZone::factory()->create(['store_id' => $a->store_id, 'sort' => 1]);
        ShippingZone::factory()->create(['store_id' => $a->store_id, 'is_active' => false]);

        $this->assertSame([$b->id, $a->id], ShippingZone::active()->pluck('id')->all());
    }
}
