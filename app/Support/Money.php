<?php

namespace App\Support;

use App\Models\StoreSettings;

class Money
{
    /** Minor units are always 1/100 of a major unit (GMD, MYR). */
    public static function format(int $minor, StoreSettings $s): string
    {
        $amount = number_format($minor / 100, $s->currency_display_decimals, '.', ',');

        return strtr($s->currency_format, [
            '{code}' => $s->currency_code,
            '{symbol}' => $s->currency_symbol,
            '{amount}' => $amount,
        ]);
    }
}
