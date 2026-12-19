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

    /** Parse a major-unit string ("1250", "12.5") to minor units without floats; null when malformed (negative, >2 decimals). */
    public static function toMinor(mixed $input): ?int
    {
        if (! is_string($input) && ! is_int($input)) {
            return null;
        }
        if (! preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', trim((string) $input), $m)) {
            return null;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    /** Inverse of toMinor for form fields: 1250 -> "12.50", 100000 -> "1000". */
    public static function toMajor(int $minor): string
    {
        return intdiv($minor, 100).($minor % 100 ? '.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT) : '');
    }

    /** Validation rule for major-unit inputs: rejects negatives, >2 decimals, non-numbers. */
    public static function rule(): \Closure
    {
        return fn ($attr, $value, $fail) => self::toMinor($value) === null ? $fail(__('admin.settings.money_invalid')) : null;
    }
}
