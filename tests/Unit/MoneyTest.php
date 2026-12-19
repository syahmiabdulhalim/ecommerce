<?php

namespace Tests\Unit;

use App\Models\StoreSettings;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_gmd_without_decimals(): void
    {
        $s = new StoreSettings(['currency_code' => 'GMD', 'currency_format' => '{code} {amount}', 'currency_symbol' => 'D', 'currency_display_decimals' => 0]);
        $this->assertSame('GMD 1,250', Money::format(125000, $s));
    }

    public function test_formats_myr_with_symbol_and_two_decimals(): void
    {
        $s = new StoreSettings(['currency_code' => 'MYR', 'currency_format' => '{symbol}{amount}', 'currency_symbol' => 'RM', 'currency_display_decimals' => 2]);
        $this->assertSame('RM38.00', Money::format(3800, $s));
    }
}
