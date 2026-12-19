<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\StoreSettings;
use App\Support\Money;
use Carbon\CarbonInterface;

/** The single source of price truth: cards, detail, cart, checkout and WhatsApp all call this. */
class Pricing
{
    public static function regularPrice(ProductVariant $v): int
    {
        return $v->price_minor ?? $v->product->price_minor;
    }

    public static function isOnSale(ProductVariant $v, ?CarbonInterface $at = null): bool
    {
        $at ??= now();
        $p = $v->product;

        return $p->sale_price_minor !== null
            && $p->sale_price_minor < self::regularPrice($v)
            && ($p->sale_starts_at === null || $p->sale_starts_at <= $at)
            && ($p->sale_ends_at === null || $p->sale_ends_at >= $at);
    }

    public static function unitPrice(ProductVariant $v, ?CarbonInterface $at = null): int
    {
        return self::isOnSale($v, $at) ? $v->product->sale_price_minor : self::regularPrice($v);
    }

    public static function discountPercent(ProductVariant $v): ?int
    {
        if (! self::isOnSale($v)) {
            return null;
        }
        $regular = self::regularPrice($v);

        return (int) round(($regular - self::unitPrice($v)) / $regular * 100);
    }

    /** e.g. "GMD 180 / kg"; null when the product has no unit measure. */
    public static function unitPriceText(ProductVariant $v, StoreSettings $s): ?string
    {
        $p = $v->product;
        if ($p->unit_measure === null || (float) $p->unit_quantity <= 0) {
            return null;
        }
        $perUnit = (int) round(self::unitPrice($v) / (float) $p->unit_quantity);

        return Money::format($perUnit, $s).' / '.$p->unit_measure;
    }
}
