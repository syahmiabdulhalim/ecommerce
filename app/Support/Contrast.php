<?php

namespace App\Support;

class Contrast
{
    /** WCAG contrast ratio of two #RRGGBB colours (1.0 to 21.0), rounded to 3 decimals so 4.497 never passes as 4.5. */
    public static function ratio(string $hex1, string $hex2): float
    {
        [$a, $b] = [self::luminance($hex1), self::luminance($hex2)];

        return round((max($a, $b) + 0.05) / (min($a, $b) + 0.05), 3);
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(function ($v) {
            $v = hexdec($v) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}
