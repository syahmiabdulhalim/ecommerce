<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    /** Customers are orders grouped by phone; cancelled orders count as orders but not as spend. */
    private function grouped(Request $request)
    {
        $q = Order::query()->selectRaw("buyer_phone, MAX(buyer_name) as name, COUNT(*) as orders_count, COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_minor ELSE 0 END), 0) as spent_minor")
            ->groupBy('buyer_phone')->orderByDesc('spent_minor')->orderBy('buyer_phone');
        if (is_string($request->q) && trim($request->q) !== '') {
            $q->search(trim($request->q));
        }

        return $q;
    }

    public function index(Request $request)
    {
        $s = app(CurrentStore::class)->get()->settings;

        return Inertia::render('Customers/Index', [
            'urls' => ['index' => route('admin.customers.index'), 'export' => route('admin.customers.export')],
            'filters' => ['q' => is_string($request->q) ? $request->q : ''],
            'customers' => $this->grouped($request)->paginate(config('store.admin.per_page'))->withQueryString()->through(fn ($c) => [
                'phone' => $c->buyer_phone, 'name' => $c->name, 'orders' => (int) $c->orders_count, 'total' => Money::format((int) $c->spent_minor, $s),
                'ordersUrl' => route('admin.orders.index', ['q' => $c->buyer_phone]),
            ]),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $q = $this->grouped($request);

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['name', 'phone', 'orders', 'total_spent']);
            foreach ($q->cursor() as $c) {
                fputcsv($out, [$this->safe($c->name), $this->safe($c->buyer_phone), $c->orders_count, Money::toMajor((int) $c->spent_minor)]);
            }
            fclose($out);
        }, 'customers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Spreadsheet formula injection: a leading = + - @ (or tab/CR) gets a quote prefix. */
    private function safe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}
