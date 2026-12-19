<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Support\CurrentStore;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class DashboardTest extends AdminTestCase
{
    private function order(array $attrs, int $qty = 1, string $name = 'Rice'): Order
    {
        app(CurrentStore::class)->set($this->store);
        $o = Order::create($attrs + [
            'number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => [], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
        ]);
        $o->items()->create(['product_id' => Product::first()->id, 'product_name' => $name, 'variant_name' => 'D', 'unit_price_minor' => 100, 'qty' => $qty, 'line_total_minor' => 100 * $qty]);

        return $o;
    }

    public function test_dashboard_figures(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');
        $this->order(['status' => 'paid', 'total_minor' => 125000, 'confirmed_at' => now()], 3, 'Rice');
        $this->order(['status' => 'paid', 'total_minor' => 50000, 'confirmed_at' => now()->startOfMonth()], 2, 'Oil');
        $this->order(['status' => 'paid', 'total_minor' => 700000, 'confirmed_at' => now()->startOfMonth()->subSecond()], 1, 'Old');
        $this->order(['status' => 'cancelled', 'total_minor' => 99900, 'confirmed_at' => now(), 'cancelled_at' => now()], 9, 'Ghost');
        $this->order([], 1, 'Pending');

        $owner = $this->userWithRole('owner');
        // Sales today is the default period; this month is ?period=month. Best sellers follow the period, so all three show for the year.
        $this->actingAs($owner)->get($this->url())->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Dashboard')->where('period', 'day')
            ->where('sales.value', fn ($v) => str_contains($v, '1,250'))
            ->where('pending.count', 1)
            ->where('sales.has_sales', true));
        $this->actingAs($owner)->get($this->url('?period=month'))->assertInertia(fn (Assert $p) => $p
            ->where('sales.value', fn ($v) => str_contains($v, '1,750')));
        $this->actingAs($owner)->get($this->url('?period=year'))->assertInertia(fn (Assert $p) => $p
            ->has('bestSellers', 3)
            ->where('bestSellers.0.name', 'Rice')->where('bestSellers.0.qty', 3)->where('bestSellers.0.sales', 'GMD 3')
            ->where('bestSellers.1.name', 'Oil'));
    }

    public function test_today_follows_store_timezone(): void
    {
        $this->travelTo(now()->setDay(15)->setTime(0, 30)); // 00:30 UTC = 08:30 in Kuala Lumpur
        $this->store->settings->update(['timezone' => 'Asia/Kuala_Lumpur']);
        // 23:00 UTC yesterday = 07:00 today in Kuala Lumpur.
        $this->order(['status' => 'paid', 'total_minor' => 125000, 'confirmed_at' => now()->subMinutes(90)]);

        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertInertia(fn (Assert $p) => $p
            ->where('sales.value', fn ($v) => str_contains($v, '1,250')));
    }

    public function test_low_stock_variants(): void
    {
        app(CurrentStore::class)->set($this->store);
        \App\Models\ProductVariant::query()->update(['stock' => 100, 'low_stock_threshold' => 5]);
        $v = Product::first()->variants()->first();
        $v->update(['stock' => 5]);

        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertInertia(fn (Assert $p) => $p
            ->has('lowStock', 1)->where('lowStock.0.id', $v->id));
    }

    public function test_dashboard_hides_sales_for_staff(): void
    {
        $this->order(['status' => 'paid', 'total_minor' => 125000, 'confirmed_at' => now()]);
        $this->actingAs($this->userWithRole('staff'))->get($this->url())->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('sales', null)->where('can.view-finance', false)->where('can.manage-catalog', true));
    }

    // Wednesday 17 June 2026, 10:00 UTC (Africa/Banjul is UTC+0, the template's zone).
    private const NOW = '2026-06-17 10:00:00';

    /** One confirmed sale per boundary: each period's total is a distinct sum. */
    private function seedSales(): void
    {
        Carbon::setTestNow(self::NOW);
        foreach ([
            ['2026-06-17 09:00:00', 10000],   // today
            ['2026-06-15 00:00:00', 20000],   // Monday: this week
            ['2026-06-14 23:59:59', 40000],   // Sunday: last week, this month
            ['2026-06-01 00:00:00', 80000],   // this month
            ['2026-05-31 23:59:59', 160000],  // last month
            ['2026-01-01 00:00:00', 320000],  // this year
            ['2025-12-31 23:59:59', 640000],  // last year
        ] as [$at, $minor]) {
            $this->order(['status' => 'paid', 'total_minor' => $minor, 'confirmed_at' => $at, 'created_at' => $at]);
        }
    }

    private function dash(string $query = '', string $role = 'owner')
    {
        return $this->actingAs($this->userWithRole($role))->get($this->url($query))->assertOk();
    }

    public function test_period_boundaries_week_starts_monday(): void
    {
        $this->seedSales();
        foreach (['day' => 'GMD 100', 'week' => 'GMD 300', 'month' => 'GMD 1,500', 'year' => 'GMD 6,300'] as $period => $sum) {
            $this->dash("?period=$period")->assertInertia(fn (Assert $p) => $p->where('period', $period)->where('sales.value', $sum));
        }
    }

    public function test_period_boundaries_follow_store_timezone(): void
    {
        Carbon::setTestNow('2026-06-17 20:00:00'); // 04:00 on the 18th in Kuala Lumpur
        $this->order(['status' => 'paid', 'total_minor' => 10000, 'confirmed_at' => '2026-06-17 17:00:00']); // 01:00 on the 18th in KL
        $this->order(['status' => 'paid', 'total_minor' => 20000, 'confirmed_at' => '2026-06-17 15:00:00']); // 23:00 on the 17th in KL
        $this->dash()->assertInertia(fn (Assert $p) => $p->where('sales.value', 'GMD 300'));

        $this->store->settings->update(['timezone' => 'Asia/Kuala_Lumpur']);
        $this->dash()->assertInertia(fn (Assert $p) => $p->where('sales.value', 'GMD 100'));
        // KL's week began Monday 15th 00:00 local = Sunday 14th 16:00 UTC.
        $this->order(['status' => 'paid', 'total_minor' => 40000, 'confirmed_at' => '2026-06-14 16:30:00']);
        $this->dash('?period=week')->assertInertia(fn (Assert $p) => $p->where('sales.value', 'GMD 700'));
    }

    public function test_previous_period_comparison_wording(): void
    {
        $this->seedSales();
        // Today 100 vs nothing yesterday; this week 300 vs last week 400; this year 6,300 vs 6,400.
        $this->dash()->assertInertia(fn (Assert $p) => $p
            ->where('sales.change', 'No sales yesterday')
            ->where('summary.orders.value', 1)->where('summary.orders.change', 'None yesterday'));
        $this->dash('?period=week')->assertInertia(fn (Assert $p) => $p
            ->where('sales.change', '−25% vs last week')
            ->where('summary.orders.value', 2)->where('summary.orders.change', '1 more vs last week'));
        $this->dash('?period=month')->assertInertia(fn (Assert $p) => $p
            ->where('summary.orders.value', 4)->where('summary.orders.change', '3 more vs last month')
            ->where('sales.change', '−6% vs last month'));
        $this->dash('?period=year')->assertInertia(fn (Assert $p) => $p
            ->where('summary.orders.change', '5 more vs last year')->where('sales.change', '−2% vs last year')
            ->where('summary.aov.value', 'GMD 1,050'));
    }

    public function test_summary_units_customers_and_cancelled(): void
    {
        Carbon::setTestNow(self::NOW);
        $this->order(['status' => 'paid', 'confirmed_at' => now(), 'buyer_phone' => '+2201111111'], 4);
        $this->order(['status' => 'paid', 'confirmed_at' => now(), 'buyer_phone' => '+2202222222', 'created_at' => '2026-06-10 10:00:00'], 2);
        $this->order(['status' => 'cancelled', 'confirmed_at' => now(), 'cancelled_at' => now(), 'buyer_phone' => '+2203333333'], 9);
        $this->order(['status' => 'cancelled', 'cancelled_at' => '2026-06-16 10:00:00', 'buyer_phone' => '+2201111111', 'created_at' => '2026-06-16 09:00:00']);
        $this->order(['status' => 'paid', 'confirmed_at' => '2026-06-16 10:00:00', 'buyer_phone' => '+2204444444', 'created_at' => '2026-06-16 10:00:00'], 9);

        // +2201111111 first ordered yesterday, so today's only new customer is +2203333333.
        $this->dash()->assertInertia(fn (Assert $p) => $p
            ->where('summary.units.value', 6)->where('summary.units.change', '3 fewer vs yesterday')
            ->where('summary.customers.value', 1)->where('summary.customers.change', '1 fewer vs yesterday')
            ->where('summary.cancelled.value', 1)->where('summary.cancelled.change', 'Same as yesterday')
            ->where('summary.orders.value', 1)->where('summary.orders.change', 'Same as yesterday'));
    }

    public function test_invalid_period_falls_back_to_day(): void
    {
        $this->seedSales();
        foreach (['?period=decade', '?period[]=year', '?period='] as $q) {
            $this->dash($q)->assertInertia(fn (Assert $p) => $p->where('period', 'day')->where('sales.value', 'GMD 100'));
        }
    }

    public function test_staff_gets_units_and_alerts_but_no_money(): void
    {
        $this->seedSales();
        $this->order([], 1);
        $this->dash('?period=year', 'staff')->assertInertia(fn (Assert $p) => $p
            ->where('sales', null)->where('chart', null)->where('summary.aov', null)
            ->where('summary.units.value', 6)->where('bestSellers.0.sales', null)
            ->where('alerts.0.key', 'pending'));
    }

    public function test_chart_buckets_are_zero_filled_in_store_time(): void
    {
        $this->seedSales();
        $this->dash()->assertInertia(fn (Assert $p) => $p->has('chart.buckets', 24)
            ->where('chart.buckets.9.minor', 10000)->where('chart.buckets.10.minor', 0));
        $this->dash('?period=week')->assertInertia(fn (Assert $p) => $p->has('chart.buckets', 7)
            ->where('chart.buckets.0.minor', 20000)->where('chart.buckets.2.minor', 10000)->where('chart.buckets.6.minor', 0));
        $this->dash('?period=month')->assertInertia(fn (Assert $p) => $p->has('chart.buckets', 30)
            ->where('chart.buckets.0.minor', 80000)->where('chart.buckets.13.minor', 40000));
        $this->dash('?period=year')->assertInertia(fn (Assert $p) => $p->has('chart.buckets', 12)
            ->where('chart.buckets.0.minor', 320000)->where('chart.buckets.5.minor', 150000)->where('chart.buckets.11.minor', 0));
    }

    public function test_stock_movement_in_and_out(): void
    {
        Carbon::setTestNow(self::NOW);
        app(CurrentStore::class)->set($this->store);
        [$a, $b] = Product::with('variants')->take(2)->get()->map(fn ($p) => $p->variants->first()->setRelation('product', $p))->all();
        InventoryMovement::create(['variant_id' => $a->id, 'change' => -3, 'reason' => 'order_confirmed']);
        InventoryMovement::create(['variant_id' => $b->id, 'change' => -1, 'reason' => 'order_confirmed']);
        InventoryMovement::create(['variant_id' => $a->id, 'change' => 10, 'reason' => 'manual']);
        InventoryMovement::create(['variant_id' => $b->id, 'change' => 2, 'reason' => 'order_cancelled']);
        InventoryMovement::create(['variant_id' => $a->id, 'change' => -50, 'reason' => 'manual', 'created_at' => '2026-06-16 10:00:00']);

        $this->dash()->assertInertia(fn (Assert $p) => $p
            ->where('stock.in', 12)->where('stock.out', 4)
            ->has('stock.top', 2)->where('stock.top.0.name', $a->product->name)->where('stock.top.0.qty', 3));
    }

    public function test_alerts_counts_and_links(): void
    {
        Carbon::setTestNow(self::NOW);
        app(CurrentStore::class)->set($this->store);
        ProductVariant::query()->update(['stock' => 100, 'low_stock_threshold' => 5]);
        [$out, $low] = ProductVariant::take(2)->get()->all();
        $out->update(['stock' => 0]);
        $low->update(['stock' => 3]);
        $this->order([]);
        $this->order(['created_at' => now()->subHours(30)]);

        $this->dash()->assertInertia(fn (Assert $p) => $p
            ->where('alerts.0', ['key' => 'pending', 'count' => 2, 'label' => '2 orders awaiting action', 'url' => route('admin.orders.index', ['status' => 'pending_payment'])])
            ->where('alerts.1.key', 'unpaid')->where('alerts.1.count', 1)
            ->where('alerts.2.key', 'out_of_stock')->where('alerts.2.count', 1)->where('alerts.2.url', route('admin.products.index', ['low' => 1]))
            ->where('alerts.3.key', 'low_stock')->where('alerts.3.count', 1)
            ->where('alerts.4.key', 'checklist')->where('alerts.4.url', route('admin.checklist.index')));
        // Staff cannot open the checklist, so it is not offered.
        $this->dash('', 'staff')->assertInertia(fn (Assert $p) => $p->has('alerts', 4));
    }

    public function test_orders_by_status_in_period(): void
    {
        $this->seedSales();
        $this->order([]);
        $this->order(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->dash()->assertInertia(fn (Assert $p) => $p
            ->where('statuses', fn ($s) => collect($s)->pluck('count', 'status')->all() === ['pending_payment' => 1, 'paid' => 1, 'cancelled' => 1]));
    }

    public function test_other_store_orders_are_not_counted(): void
    {
        $this->seedSales();
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        Order::create([
            'number' => 'ORD-ZZZ', 'status' => 'paid', 'buyer_name' => 'X', 'buyer_phone' => '+2207000000', 'shipping_snapshot' => [], 'subtotal_minor' => 1, 'shipping_minor' => 0,
            'total_minor' => 990000, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => 'k1', 'confirmed_at' => now(),
        ]);
        Order::create([
            'number' => 'ORD-ZZY', 'buyer_name' => 'X', 'buyer_phone' => '+2207000000', 'shipping_snapshot' => [], 'subtotal_minor' => 1, 'shipping_minor' => 0,
            'total_minor' => 1, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => 'k2',
        ]);
        $this->dash()->assertInertia(fn (Assert $p) => $p->where('sales.value', 'GMD 100')->where('summary.orders.value', 1)
            ->where('pending.count', 0)->where('alerts', fn ($a) => ! collect($a)->pluck('key')->intersect(['pending', 'unpaid'])->count()));
    }

    public function test_empty_dashboard_and_shared_props(): void
    {
        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('pending.count', 0)->where('bestSellers', [])->where('sales.has_sales', false)->where('alerts', fn ($a) => ! collect($a)->pluck('key')->intersect(['pending', 'unpaid'])->count())
            ->where('store.is_demo', true)->where('store.ref_code', $this->store->ref_code)
            ->where('auth.user.role', 'owner')->has('t.dashboard')->has('can')->has('nav'));
    }

    public function test_demo_banner_and_noindex_on_root_view(): void
    {
        $this->get($this->url('/login'))->assertOk()->assertSee('DEMO')->assertSee('noindex', false);
        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertSee('DEMO')->assertSee('noindex', false);
    }
}
