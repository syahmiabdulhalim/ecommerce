<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSettings;
use App\Rules\SalePriceBelowRegular;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $price, ?int $sale = null, ?string $starts = null, ?string $ends = null, ?int $variantPrice = null, array $product = []): ProductVariant
    {
        $p = Product::factory()->create(array_merge([
            'price_minor' => $price,
            'sale_price_minor' => $sale,
            'sale_starts_at' => $starts ? now()->modify($starts) : null,
            'sale_ends_at' => $ends ? now()->modify($ends) : null,
        ], $product));
        $v = $p->variants()->first();
        $v->update(['price_minor' => $variantPrice]);

        return $v->fresh();
    }

    public function test_sale_applies_only_inside_window_and_when_lower(): void
    {
        $v = $this->variant(100000, 80000, '-1 day', '+1 day');
        $this->assertSame(80000, Pricing::unitPrice($v));
        $this->assertSame(100000, Pricing::unitPrice($v, now()->addDays(2)));
    }

    public function test_sale_not_lower_than_regular_is_ignored(): void
    {
        $v = $this->variant(100000, 120000);
        $this->assertSame(100000, Pricing::unitPrice($v));
        $this->assertFalse(Pricing::isOnSale($v));
    }

    public function test_variant_price_overrides_product_price(): void
    {
        $v = $this->variant(100000, variantPrice: 50000);
        $this->assertSame(50000, Pricing::regularPrice($v));
        $this->assertSame(50000, Pricing::unitPrice($v));
    }

    public function test_discount_percent_from_real_prices(): void
    {
        $this->assertSame(25, Pricing::discountPercent($this->variant(100000, 75000)));
        $this->assertNull(Pricing::discountPercent($this->variant(100000)));
    }

    public function test_unit_price_text(): void
    {
        $v = $this->variant(90000, product: ['unit_label' => '5kg', 'unit_quantity' => 5, 'unit_measure' => 'kg']);
        $s = StoreSettings::factory()->make();
        $this->assertSame('GMD 180 / kg', Pricing::unitPriceText($v, $s));
        $this->assertNull(Pricing::unitPriceText($this->variant(90000), $s));
    }

    public function test_rule_rejects_sale_price_equal_or_higher(): void
    {
        $fails = fn ($d) => Validator::make($d, ['sale_price_minor' => [new SalePriceBelowRegular]])->fails();
        $this->assertTrue($fails(['price_minor' => 1000, 'sale_price_minor' => 1000]));
        $this->assertTrue($fails(['price_minor' => 1000, 'sale_price_minor' => 1500]));
        $this->assertFalse($fails(['price_minor' => 1000, 'sale_price_minor' => 900]));
    }
}
