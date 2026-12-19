<?php

namespace App\Services;

use App\Models\Order;
use App\Support\CurrentStore;
use App\Support\Money;

class WhatsApp
{
    /** An empty number gives the "share with anyone" link (wa.me/?text=). */
    public static function link(string $e164, string $text): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', $e164).'?text='.rawurlencode($text);
    }

    /** The same text the buyer sees on the order page; all money goes through Money::format. */
    public static function orderMessage(Order $o): string
    {
        $s = app(CurrentStore::class)->get()->settings;
        $m = fn (int $minor) => Money::format($minor, $s);
        $snap = $o->shipping_snapshot;
        $method = collect($s->payment_methods)->firstWhere('key', $o->payment_method_key)['label'] ?? $o->payment_method_key;

        $lines = [__('checkout.wa_title', ['number' => $o->number]), ''];
        foreach ($o->items as $i) {
            $name = $i->variant_name && $i->variant_name !== 'Default' ? "$i->product_name ($i->variant_name)" : $i->product_name;
            $lines[] = "- $name: $i->qty x ".$m($i->unit_price_minor);
        }
        array_push($lines, '',
            __('checkout.subtotal').': '.$m($o->subtotal_minor),
            __('checkout.delivery').': '.$m($o->shipping_minor),
            __('checkout.total').': '.$m($o->total_minor), '',
            __('checkout.wa_name').': '.$o->buyer_name,
            __('checkout.wa_phone').': '.$o->buyer_phone,
            __('checkout.wa_area').': '.$snap['zone_name'],
        );
        foreach (['address' => 'wa_address', 'landmark' => 'wa_landmark', 'plus_code' => 'wa_plus_code'] as $k => $label) {
            if (filled($snap[$k] ?? null)) {
                $lines[] = __("checkout.$label").': '.$snap[$k];
            }
        }
        if ($r = $o->recipient) {
            $lines[] = __('checkout.wa_recipient').': '.implode(', ', array_filter([$r['name'], $r['phone'], $r['area'], $r['landmark'], $r['plus_code']]));
        }
        $lines[] = __('checkout.wa_payment').': '.$method;

        return implode("\n", $lines);
    }
}
