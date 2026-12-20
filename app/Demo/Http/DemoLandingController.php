<?php

namespace App\Demo\Http;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Services\CartQuoter;
use App\Services\Pricing;
use App\Services\WhatsApp;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DemoLandingController
{
    private const SAMPLES = 4;

    public const COOKIE = 'demo_store';

    // Read-only on purpose: WhatsApp link-preview bots GET this URL and must not create stores.
    public function __invoke(Request $request)
    {
        $data = $this->viewData(($p = $request->query('p')) && is_string($p) ? mb_substr($p, 0, 64) : null, $own = self::ownStore($request));
        $response = response()->view('demo.landing', $data);

        // A pruned, expired or invalid store: forget it so the plain Start demo clones again.
        return ! $own && $request->cookies->has(self::COOKIE) ? $response->withoutCookie(self::COOKIE) : $response;
    }

    /**
     * The visitor's own live demo store from the demo_store cookie, or null.
     * It only chooses where to send the visitor; it never logs anyone in.
     */
    public static function ownStore(Request $request): ?Store
    {
        $ref = $request->cookie(self::COOKIE);
        if (! is_string($ref) || ! preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $ref)) {
            return null;
        }
        $store = Store::where('ref_code', $ref)->where('is_demo', true)->where('is_template', false)->first();

        return $store && ! $store->isExpired() ? $store : null;
    }

    /** Also used by DemoStartController to show the landing again with the rate-limit reason. */
    public function viewData(?string $prospect, ?Store $own = null): array
    {
        $samples = $this->samples();

        return [
            'prospect' => $prospect,
            'ownUrl' => $own ? route('admin.home', ['ref' => $own->ref_code]) : null,
            'samples' => $samples,
            // the no-JS example: one of each sample, the same text the live preview builds
            'example' => $samples->isEmpty() ? null : $this->message($samples->map(fn ($s) => ['id' => $s['id'], 'qty' => 1])->values()->all()),
        ];
    }

    /** "Try an order": the exact WhatsApp order message for a few TEMPLATE products. Saves nothing. */
    public function preview(Request $request)
    {
        $ids = $this->samples()->pluck('id')->all();
        if ($extra = array_diff(array_keys($request->all()), ['lines'])) {
            throw ValidationException::withMessages(['lines' => __('store.demo_try_unknown', ['keys' => implode(', ', $extra)])]);
        }
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:'.max(1, count($ids))],
            'lines.*' => ['required', 'array:id,qty'],
            'lines.*.id' => ['required', 'integer', 'distinct', Rule::in($ids)],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'lines.*.id.in' => __('store.demo_try_bad_product'),
            'lines.*.qty' => __('store.demo_try_bad_qty'),
        ]);

        return response()->json($this->message($data['lines']));
    }

    /** The landing's sample products: featured, single-variant, in stock, with a photo, from the TEMPLATE store. */
    private function samples(): Collection
    {
        return $this->inTemplate(fn (Store $t) => Product::active()->inStock()->forCards()->where('is_featured', true)->orderBy('sort')->get()
            ->filter(fn ($p) => $p->variants->count() === 1 && $p->images->isNotEmpty())
            ->take(self::SAMPLES)
            ->map(fn ($p) => ['id' => $p->variants->first()->id, 'name' => $p->name, 'image' => $p->images->first()->url('sm'),
                'price_text' => Money::format(Pricing::unitPrice($p->variants->first()), $t->settings)])
            ->values()) ?? collect();
    }

    /** Prices, delivery and total from the real cart quoter; the text from the real WhatsApp builder. */
    private function message(array $lines): array
    {
        return $this->inTemplate(function (Store $t) use ($lines) {
            $zone = ShippingZone::active()->where('type', 'delivery')->first();
            $q = app(CartQuoter::class)->quote(array_map(fn ($l) => ['variant_id' => (int) $l['id'], 'qty' => (int) $l['qty']], $lines), $zone?->id);
            $order = (new Order)->forceFill([
                'number' => __('store.demo_try_number'), 'buyer_name' => __('store.demo_try_buyer'), 'buyer_phone' => '+220 000 0000',
                'subtotal_minor' => $q->subtotalMinor, 'shipping_minor' => $q->shipping->feeMinor ?? 0, 'total_minor' => $q->totalMinor,
                'shipping_snapshot' => ['zone_name' => $zone?->name ?? '-'], 'payment_method_key' => 'cod',
            ]);
            $order->setRelation('items', collect($q->lines)->where('available', true)->map(fn ($l) => (new OrderItem)->forceFill([
                'product_name' => $l->productName, 'variant_name' => $l->variantName, 'qty' => $l->qty, 'unit_price_minor' => $l->unitPriceMinor,
            ]))->values());

            return ['message' => WhatsApp::orderMessage($order), 'total_text' => Money::format($q->totalMinor, $t->settings)];
        });
    }

    private function inTemplate(\Closure $fn): mixed
    {
        $template = Store::where('ref_code', config('store.demo.template_ref'))->first();
        if (! $template) {
            return null;
        }
        $current = app(CurrentStore::class);
        $current->set($template);
        try {
            return $fn($template);
        } finally {
            $current->clear();
        }
    }
}
