<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ShippingZoneController extends Controller
{
    private const AUDITED = ['name', 'type', 'fee_minor', 'eta_text', 'is_active'];

    public function index()
    {
        return Inertia::render('Shipping/Index', [
            'zones' => ShippingZone::orderBy('sort')->orderBy('id')->get()->map(fn ($z) => $z->only(['id', 'name', 'type', 'eta_text', 'is_active', 'sort', 'pickup_address', 'pickup_hours']) + [
                'fee' => Money::toMajor($z->fee_minor), 'saveUrl' => route('admin.shipping.update', $z->id), 'destroyUrl' => route('admin.shipping.destroy', $z->id),
            ])->all(),
            'storeUrl' => route('admin.shipping.store'),
        ]);
    }

    public function store(Request $request)
    {
        $zone = ShippingZone::create($this->validated($request));
        AuditLog::record('shipping_zone.created', $zone, [], $zone->only(self::AUDITED));

        return back()->with('success', __('admin.shipping.saved'));
    }

    public function update(Request $request, int $id)
    {
        $zone = ShippingZone::findOrFail($id);
        $old = $zone->only(self::AUDITED);
        $zone->update($this->validated($request));
        AuditLog::record('shipping_zone.updated', $zone, $old, $zone->fresh()->only(self::AUDITED));

        return back()->with('success', __('admin.shipping.saved'));
    }

    public function destroy(int $id)
    {
        $zone = ShippingZone::findOrFail($id);
        // Orders keep their snapshot, but the zone row stays traceable: deactivate instead of deleting.
        if (Order::where('shipping_zone_id', $zone->id)->exists()) {
            $zone->update(['is_active' => false]);
            AuditLog::record('shipping_zone.updated', $zone, ['is_active' => true], ['is_active' => false]);

            return back()->with('success', __('admin.shipping.deactivated'));
        }
        AuditLog::record('shipping_zone.deleted', $zone, $zone->only(self::AUDITED));
        $zone->delete();

        return back()->with('success', __('admin.shipping.deleted'));
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(['delivery', 'pickup'])],
            'fee' => ['required', Money::rule()],
            'eta_text' => ['nullable', 'string', 'max:80'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'pickup_hours' => ['nullable', 'string', 'max:255'],
            'sort' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['boolean'],
        ]);
        $d['fee_minor'] = Money::toMinor($d['fee']);
        unset($d['fee']);

        return $d + ['is_active' => $request->boolean('is_active')];
    }
}
