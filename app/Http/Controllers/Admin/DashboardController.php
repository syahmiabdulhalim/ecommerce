<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\PublishChecklist;
use App\Support\CurrentStore;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public const PERIODS = ['day', 'week', 'month', 'year'];

    public function __invoke(Request $request, PublishChecklist $checklist)
    {
        abort_unless(Gate::allows('view-admin'), 403);
        $store = app(CurrentStore::class)->get();
        $settings = $store->settings;
        // A bad or missing period quietly shows today rather than an error page.
        $period = Validator::make($request->only('period'), ['period' => ['required', 'string', 'in:'.implode(',', self::PERIODS)]])->fails() ? 'day' : $request->period;
        $finance = Gate::allows('view-finance');
        $fmt = fn (int $minor) => Money::format($minor, $settings);

        // Periods run to date from midnight / Monday / the 1st / 1 January on the store's clock; timestamps are stored in UTC.
        $local = now($settings->timezone);
        $start = $period === 'week' ? $local->copy()->startOfWeek(CarbonInterface::MONDAY) : $local->copy()->startOf($period);
        $range = [$start->copy()->utc(), $start->copy()->add(1, $period)->utc()];
        $before = [$start->copy()->sub(1, $period)->utc(), $range[0]];
        $cur = $this->metrics($range);
        $was = $this->metrics($before);
        $vs = __("admin.dashboard.vs.$period");
        $stat = fn (string $k, bool $money = false) => [
            'value' => $money ? $fmt($cur[$k]) : $cur[$k],
            'change' => $this->change($cur[$k], $was[$k], $money, $vs),
        ];

        $pending = Order::where('status', 'pending_payment');
        $lowUrl = route('admin.products.index', ['low' => 1]);
        $pendingUrl = route('admin.orders.index', ['status' => 'pending_payment']);
        $alerts = collect([
            ['pending', $pending->clone()->count(), $pendingUrl],
            ['unpaid', $pending->clone()->where('created_at', '<', now()->subDay())->count(), $pendingUrl],
            ['out_of_stock', ProductVariant::where('stock', '<=', 0)->count(), $lowUrl],
            ['low_stock', ProductVariant::where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold')->count(), $lowUrl],
            // Only owners can open the checklist, so only they are pointed at it.
            ['checklist', Gate::allows('manage-settings') ? collect($checklist->items($store))->reject(fn ($i) => $i['done'] || $i['waived'])->count() : 0, route('admin.checklist.index')],
        ])->filter(fn ($a) => $a[1] > 0)->map(fn ($a) => [
            'key' => $a[0], 'count' => $a[1], 'label' => trans_choice("admin.dashboard.alerts.$a[0]", $a[1], ['count' => $a[1]]), 'url' => $a[2],
        ])->values();

        $moves = fn () => InventoryMovement::where('inventory_movements.created_at', '>=', $range[0])->where('inventory_movements.created_at', '<', $range[1]);
        $statusCounts = Order::where('created_at', '>=', $range[0])->where('created_at', '<', $range[1])
            ->groupBy('status')->selectRaw('status, count(*) as n')->pluck('n', 'status');

        return Inertia::render('Dashboard', [
            'period' => $period,
            'periods' => collect(self::PERIODS)->map(fn ($p) => ['key' => $p, 'label' => __("admin.dashboard.periods.$p"), 'url' => route('admin.home', ['period' => $p])]),
            'sales' => $finance ? $stat('sales', true) + [
                'has_sales' => Order::whereNotNull('confirmed_at')->whereNull('cancelled_at')->exists(),
            ] : null,
            'summary' => [
                'orders' => $stat('orders'),
                'aov' => $finance ? $stat('aov', true) : null,
                'units' => $stat('units'),
                'customers' => $stat('customers'),
                'cancelled' => $stat('cancelled'),
            ],
            'chart' => $finance ? $this->chart($period, $start, $range, $settings->timezone, $fmt) : null,
            'alerts' => $alerts,
            'pending' => [
                'count' => $pending->clone()->count(),
                'orders' => $pending->clone()->latest()->limit(5)->get()
                    ->map(fn ($o) => ['number' => $o->number, 'buyer' => $o->buyer_name, 'total' => $fmt($o->total_minor)]),
            ],
            'lowStock' => ProductVariant::with('product:id,name')->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock')->limit(10)->get()
                ->map(fn ($v) => ['id' => $v->id, 'product' => $v->product->name, 'variant' => $v->name, 'stock' => $v->stock]),
            'bestSellers' => OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNotNull('orders.confirmed_at')->whereNull('orders.cancelled_at')
                ->where('orders.confirmed_at', '>=', $range[0])->where('orders.confirmed_at', '<', $range[1])
                ->groupBy('order_items.product_name')->orderByDesc('qty')->orderBy('order_items.product_name')->limit(5)
                ->selectRaw('order_items.product_name as name, sum(order_items.qty) as qty, sum(order_items.line_total_minor) as minor')->get()
                ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty, 'sales' => $finance ? $fmt((int) $r->minor) : null]),
            'stock' => [
                'in' => (int) $moves()->where('change', '>', 0)->sum('change'),
                'out' => -(int) $moves()->where('change', '<', 0)->sum('change'),
                'top' => $moves()->where('inventory_movements.change', '<', 0)
                    ->join('product_variants', 'product_variants.id', '=', 'inventory_movements.variant_id')
                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                    ->groupBy('products.id', 'products.name')->orderByDesc('qty')->orderBy('products.name')->limit(5)
                    ->selectRaw('products.name as name, -sum(inventory_movements.`change`) as qty')->get()
                    ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty]),
            ],
            'statuses' => collect(__('orders.status'))->filter(fn ($label, $s) => isset($statusCounts[$s]))
                ->map(fn ($label, $s) => ['status' => $s, 'label' => $label, 'count' => (int) $statusCounts[$s], 'url' => route('admin.orders.index', ['status' => $s])])->values(),
        ]);
    }

    /** @param array{0: CarbonInterface, 1: CarbonInterface} $r UTC [from, to) */
    private function metrics(array $r): array
    {
        $sold = fn () => Order::whereNotNull('confirmed_at')->whereNull('cancelled_at')->where('confirmed_at', '>=', $r[0])->where('confirmed_at', '<', $r[1]);
        $sales = (int) $sold()->sum('total_minor');
        $confirmed = $sold()->count();

        return [
            'sales' => $sales,
            'aov' => $confirmed ? intdiv($sales, $confirmed) : 0,
            'orders' => Order::where('status', '<>', 'cancelled')->where('created_at', '>=', $r[0])->where('created_at', '<', $r[1])->count(),
            'units' => (int) OrderItem::whereIn('order_id', $sold()->select('id'))->sum('qty'),
            // A customer is a phone number (as on the Customers page); new when its first order falls in the range.
            'customers' => Order::groupBy('buyer_phone')->havingRaw('MIN(created_at) >= ? AND MIN(created_at) < ?', $r)->pluck('buyer_phone')->count(),
            'cancelled' => Order::where('cancelled_at', '>=', $r[0])->where('cancelled_at', '<', $r[1])->count(),
        ];
    }

    /** "+12% vs last week" for money, "3 fewer vs last week" for counts; nothing to compare with says so. */
    private function change(int $cur, int $prev, bool $money, string $vs): string
    {
        $key = match (true) {
            $prev === 0 => $money ? 'no_sales' : 'none',
            $cur === $prev => 'same',
            $money => $cur > $prev ? 'up' : 'down',
            default => $cur > $prev ? 'more' : 'fewer',
        };

        return __("admin.dashboard.change.$key", [
            'prev' => $vs, 'n' => abs($cur - $prev), 'pct' => $prev ? abs((int) round(($cur - $prev) / $prev * 100)) : 0,
        ]);
    }

    private function chart(string $period, CarbonInterface $start, array $range, string $tz, \Closure $fmt): array
    {
        [$count, $slot, $label] = match ($period) {
            'day' => [24, fn ($t) => $t->hour, fn ($i) => sprintf('%02d:00', $i)],
            'week' => [7, fn ($t) => $t->dayOfWeekIso - 1, fn ($i) => $start->copy()->addDays($i)->isoFormat('ddd')],
            'month' => [$start->daysInMonth, fn ($t) => $t->day - 1, fn ($i) => (string) ($i + 1)],
            'year' => [12, fn ($t) => $t->month - 1, fn ($i) => $start->copy()->addMonths($i)->isoFormat('MMM')],
        };
        $sums = array_fill(0, $count, 0);
        // shortcut: buckets in PHP over the period's rows; fine at demo scale, move to SQL GROUP BY in store time past ~10k orders a period.
        Order::whereNotNull('confirmed_at')->whereNull('cancelled_at')->where('confirmed_at', '>=', $range[0])->where('confirmed_at', '<', $range[1])
            ->get(['confirmed_at', 'total_minor'])
            ->each(function ($o) use (&$sums, $slot, $tz) { $sums[$slot($o->confirmed_at->tz($tz))] += $o->total_minor; });

        return [
            'max' => max($sums),
            'buckets' => array_map(fn ($i) => ['label' => $label($i), 'minor' => $sums[$i], 'value' => $fmt($sums[$i])], array_keys($sums)),
        ];
    }
}
