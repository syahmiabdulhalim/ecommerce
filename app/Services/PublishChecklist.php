<?php

namespace App\Services;

use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\Store;

/** Req §28 items the system can verify. Relies on the current store scope, like every admin query. */
class PublishChecklist
{
    public const KEYS = ['identity', 'address_hours', 'whatsapp', 'product', 'featured', 'zone', 'payment', 'pages'];

    /** @return array<int, array{key:string,label:string,done:bool,waived:bool}> */
    public function items(Store $store): array
    {
        $s = $store->settings;
        $filled = fn (...$v) => collect($v)->every(fn ($x) => filled($x));
        $accountMethods = collect($s->payment_methods ?? [])->where('enabled', true);
        $done = [
            'identity' => $filled($s->business_name, $s->tagline),
            'address_hours' => $filled($s->address, $s->opening_hours),
            'whatsapp' => $filled($s->whatsapp_number),
            'product' => Product::active()->whereHas('images')->exists(),
            'featured' => Product::active()->inStock()->where('is_featured', true)->exists(),
            'zone' => ShippingZone::where('is_active', true)->exists(),
            // COD has no account; every other enabled method must show who to pay and where.
            'payment' => $accountMethods->isNotEmpty() && $accountMethods->every(fn ($m) => $m['key'] === 'cod' || $filled($m['holder_name'] ?? null, $m['account_number'] ?? null)),
            'pages' => Page::whereIn('key', Page::KEYS)->get()->filter(fn ($p) => $filled($p->title, trim($p->body)))->count() === count(Page::KEYS),
        ];
        $waived = $s->checklist_waivers ?? [];

        return array_map(fn ($k) => ['key' => $k, 'label' => __("admin.checklist.items.$k"), 'done' => $done[$k], 'waived' => in_array($k, $waived, true)], self::KEYS);
    }
}
