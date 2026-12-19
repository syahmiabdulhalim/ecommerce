<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Services\OrderPlacer;
use App\Services\WhatsApp;
use App\Support\CurrentStore;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function show()
    {
        $methods = collect(app(CurrentStore::class)->get()->settings->payment_methods)->where('enabled', true)
            ->map(fn ($m) => ['key' => $m['key'], 'label' => $m['label'], 'instructions' => $m['instructions'] ?? null])->values();

        return view('store.checkout', [
            'zones' => ShippingZone::active()->get(['id', 'name', 'type']),
            'methods' => $methods,
        ]);
    }

    public function store(Request $request, OrderPlacer $placer)
    {
        $cc = app(CurrentStore::class)->get()->settings->phone_country_code;
        $phone = function (string $attr, mixed $value, \Closure $fail) use ($cc) {
            if (Phone::normalize((string) $value, $cc) === null) {
                $fail(__('checkout.phone_invalid', ['example' => '701 2345']));
            }
        };
        $zoneIsDelivery = fn () => ShippingZone::active()->whereKey($request->input('zone_id'))->where('type', 'delivery')->exists();

        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'lines.*.seen_unit_price_minor' => ['nullable', 'integer'],
            'zone_id' => ['required', 'integer'],
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_phone' => ['required', 'string', 'max:30', $phone],
            'buyer_email' => ['nullable', 'email', 'max:190'],
            'address' => [Rule::requiredIf($zoneIsDelivery), 'nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'plus_code' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:500'],
            'recipient' => ['nullable', 'array'],
            'recipient.name' => ['required_with:recipient', 'string', 'max:120'],
            'recipient.phone' => ['required_with:recipient', 'string', 'max:30', $phone],
            'recipient.area' => ['required_with:recipient', 'string', 'max:120'],
            'recipient.landmark' => ['nullable', 'string', 'max:255'],
            'recipient.plus_code' => ['nullable', 'string', 'max:32'],
            'payment_method_key' => ['required', 'string', 'max:32'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]);
        $data['buyer_phone'] = Phone::normalize($data['buyer_phone'], $cc);
        if (! empty($data['recipient'])) {
            $data['recipient']['phone'] = Phone::normalize($data['recipient']['phone'], $cc);
        }

        $order = $placer->place($data);

        return response()->json(['redirect_url' => $this->placedUrl($order)]);
    }

    public function placed(string $number)
    {
        $order = Order::where('number', $number)->with(['items', 'payment'])->firstOrFail();
        $store = app(CurrentStore::class)->get();
        $settings = $store->settings;

        return view('store.order-placed', [
            'order' => $order,
            'method' => collect($settings->payment_methods)->firstWhere('key', $order->payment_method_key),
            'whatsappText' => WhatsApp::orderMessage($order),
            'demoWhatsappUrl' => $store->is_demo ? URL::signedRoute('store.demo.whatsapp', ['number' => $number]) : null,
        ]);
    }

    /** Demo only: the visitor plays shop owner by saving their own number on their demo store. */
    public function demoWhatsapp(Request $request, string $number)
    {
        $store = app(CurrentStore::class)->get();
        abort_unless($store->is_demo, 404);
        $order = Order::where('number', $number)->with('items')->firstOrFail();
        $request->validate(['whatsapp_number' => ['required', 'string', 'max:30']]);
        $e164 = Phone::normalize((string) $request->input('whatsapp_number'), $store->settings->phone_country_code);
        if ($e164 === null) {
            return back()->withErrors(['whatsapp_number' => __('checkout.phone_invalid', ['example' => '701 2345'])]);
        }
        $store->settings->update(['whatsapp_number' => $e164]);

        return redirect()->away(WhatsApp::link($e164, WhatsApp::orderMessage($order)));
    }

    private function placedUrl(Order $order): string
    {
        return URL::signedRoute('store.order.placed', ['number' => $order->number]);
    }
}
