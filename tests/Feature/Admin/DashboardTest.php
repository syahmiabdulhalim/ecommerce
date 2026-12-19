<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Product;
use App\Support\CurrentStore;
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
        $this->order(['status' => 'paid', 'total_minor' => 125000, 'confirmed_at' => now()], 3, 'Rice');
        $this->order(['status' => 'paid', 'total_minor' => 50000, 'confirmed_at' => now()->startOfMonth()->subSecond()->addSecond()->startOfMonth()], 2, 'Oil');
        $this->order(['status' => 'cancelled', 'total_minor' => 99900, 'confirmed_at' => now(), 'cancelled_at' => now()], 9, 'Ghost');
        $this->order([], 1, 'Pending');

        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Dashboard')
            ->where('sales.today', fn ($v) => str_contains($v, '1,250'))
            ->where('sales.month', fn ($v) => str_contains($v, '1,750'))
            ->where('pending.count', 1)
            ->has('bestSellers', 2)
            ->where('bestSellers.0.name', 'Rice')->where('bestSellers.0.qty', 3)
            ->where('bestSellers.1.name', 'Oil'));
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

    public function test_empty_dashboard_and_shared_props(): void
    {
        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('pending.count', 0)->where('bestSellers', [])
            ->where('store.is_demo', true)->where('store.ref_code', $this->store->ref_code)
            ->where('auth.user.role', 'owner')->has('t.dashboard')->has('can')->has('nav'));
    }

    public function test_demo_banner_and_noindex_on_root_view(): void
    {
        $this->get($this->url('/login'))->assertOk()->assertSee('DEMO')->assertSee('noindex', false);
        $this->actingAs($this->userWithRole('owner'))->get($this->url())->assertSee('DEMO')->assertSee('noindex', false);
    }
}
