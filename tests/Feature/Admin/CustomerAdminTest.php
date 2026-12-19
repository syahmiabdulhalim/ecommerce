<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class CustomerAdminTest extends AdminTestCase
{
    private function order(string $phone, string $name, int $total, string $status = 'paid'): Order
    {
        return Order::create([
            'number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => $status, 'buyer_name' => $name, 'buyer_phone' => $phone,
            'shipping_snapshot' => [], 'subtotal_minor' => $total, 'shipping_minor' => 0, 'total_minor' => $total, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    private function seedOrders(): void
    {
        app(CurrentStore::class)->set($this->store);
        $this->order('+2207012345', 'Awa', 10000);
        $this->order('+2207012345', 'Awa', 25000);
        $this->order('+2207012345', 'Awa', 99900, 'cancelled');
        $this->order('+2209998877', '=cmd|calc', 5000);
    }

    public function test_customers_grouped_by_phone(): void
    {
        $this->seedOrders();
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/customers'))->assertInertia(fn (Assert $p) => $p
            ->component('Customers/Index')->has('customers.data', 2)
            ->where('customers.data.0.phone', '+2207012345')->where('customers.data.0.orders', 3)->where('customers.data.0.total', 'GMD 350')
            ->where('customers.data.1.orders', 1));
    }

    public function test_customers_search_any_phone_format(): void
    {
        $this->seedOrders();
        $this->actingAs($this->userWithRole('owner'))->get($this->url('/customers?q='.urlencode('701 2345')))->assertInertia(fn (Assert $p) => $p
            ->has('customers.data', 1)->where('customers.data.0.phone', '+2207012345'));
    }

    public function test_csv_export_owner_only(): void
    {
        $this->seedOrders();
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/customers/export'))->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->get($this->url('/customers/export'))->assertForbidden();

        $res = $this->actingAs($this->userWithRole('owner'))->get($this->url('/customers/export'));
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringContainsString("name,phone,orders,total_spent\n", $csv);
        $this->assertStringContainsString("Awa,'+2207012345,3,350\n", $csv);
        $this->assertStringContainsString("'=cmd|calc", $csv);
    }

    public function test_csv_export_current_store_only(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $this->order('+2200000001', 'Foreign', 100);
        $this->seedOrders();
        $csv = $this->actingAs($this->userWithRole('owner'))->get($this->url('/customers/export'))->streamedContent();
        $this->assertStringNotContainsString('Foreign', $csv);
    }

    public function test_index_pages_by_eight(): void
    {
        app(CurrentStore::class)->set($this->store);
        foreach (range(10, 20) as $i) {
            $this->order("+22070000$i", "Buyer $i", 1000);
        }
        $staff = $this->userWithRole('staff');
        $this->actingAs($staff)->get($this->url('/customers'))->assertInertia(fn (Assert $p) => $p->has('customers.data', 8)->where('customers.total', 11)->where('customers.last_page', 2));
        $this->actingAs($staff)->get($this->url('/customers?page=2'))->assertInertia(fn (Assert $p) => $p->has('customers.data', 3));
    }
}
