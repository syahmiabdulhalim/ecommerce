<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        abort_unless(Gate::allows('view-admin'), 403);
        $settings = app(CurrentStore::class)->get()->settings;
        // Timestamps are stored in UTC; "today" and "this month" follow the store's own clock.
        $dayStart = now($settings->timezone)->startOfDay()->utc();
        $monthStart = now($settings->timezone)->startOfMonth()->utc();
        $sold = fn () => Order::whereNotNull('confirmed_at')->whereNull('cancelled_at');

        return Inertia::render('Dashboard', [
            'sales' => Gate::allows('view-finance') ? [
                'today' => Money::format((int) $sold()->where('confirmed_at', '>=', $dayStart)->sum('total_minor'), $settings),
                'month' => Money::format((int) $sold()->where('confirmed_at', '>=', $monthStart)->sum('total_minor'), $settings),
                'has_sales' => $sold()->where('confirmed_at', '>=', $monthStart)->exists(),
            ] : null,
            'pending' => [
                'count' => Order::where('status', 'pending_payment')->count(),
                'orders' => Order::where('status', 'pending_payment')->latest()->limit(5)->get()
                    ->map(fn ($o) => ['number' => $o->number, 'buyer' => $o->buyer_name, 'total' => Money::format($o->total_minor, $settings)]),
            ],
            'lowStock' => ProductVariant::with('product:id,name')->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock')->limit(10)->get()
                ->map(fn ($v) => ['id' => $v->id, 'product' => $v->product->name, 'variant' => $v->name, 'stock' => $v->stock]),
            'bestSellers' => OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNotNull('orders.confirmed_at')->whereNull('orders.cancelled_at')
                ->groupBy('order_items.product_name')->orderByDesc('qty')->orderBy('order_items.product_name')->limit(5)
                ->selectRaw('order_items.product_name as name, sum(order_items.qty) as qty')->get()
                ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty]),
        ]);
    }
}
