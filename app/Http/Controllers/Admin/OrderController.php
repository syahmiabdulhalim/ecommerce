<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidTransitionException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use App\Services\WhatsApp;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class OrderController extends Controller
{
    private const STATUSES = ['pending_payment', 'paid', 'processing', 'shipped', 'completed', 'cancelled', 'returned'];

    public function index(Request $request)
    {
        $s = app(CurrentStore::class)->get()->settings;
        $q = Order::query()->orderByDesc('created_at')->orderByDesc('id');
        if (is_string($request->q) && trim($request->q) !== '') {
            $q->search(trim($request->q), true);
        }
        $status = in_array($request->status, self::STATUSES, true) ? $request->status : null;
        if ($status) {
            $q->where('status', $status);
        }

        return Inertia::render('Orders/Index', [
            'urls' => ['index' => route('admin.orders.index')],
            'filters' => ['q' => is_string($request->q) ? $request->q : '', 'status' => $status],
            'statuses' => $this->statusLabels(),
            'orders' => $q->paginate(config('store.admin.per_page'))->withQueryString()->through(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'buyer_name' => $o->buyer_name, 'buyer_phone' => $o->buyer_phone,
                'total' => Money::format($o->total_minor, $s), 'created_at' => $o->created_at->format('Y-m-d H:i'),
                'url' => route('admin.orders.show', $o->id),
            ]),
        ]);
    }

    public function show(int $id)
    {
        $o = Order::with(['items', 'payment'])->findOrFail($id);
        $s = app(CurrentStore::class)->get()->settings;
        $m = fn (int $minor) => Money::format($minor, $s);
        $logs = AuditLog::where('subject_type', Order::class)->where('subject_id', $o->id)->orderByDesc('created_at')->orderByDesc('id')->get();
        $users = User::whereIn('id', $logs->pluck('user_id')->filter())->pluck('name', 'id');
        $labels = $this->statusLabels();
        $text = __('orders.wa_status', ['number' => $o->number, 'status' => $labels[$o->status], 'track' => route('store.track')]);

        return Inertia::render('Orders/Show', [
            'order' => [
                'id' => $o->id, 'number' => $o->number, 'status' => $o->status, 'status_label' => $labels[$o->status], 'mode' => $o->mode,
                'buyer_name' => $o->buyer_name, 'buyer_phone' => $o->buyer_phone, 'buyer_email' => $o->buyer_email, 'notes' => $o->notes,
                'recipient' => $o->recipient, 'shipping' => $o->shipping_snapshot, 'plus_code' => $o->shipping_snapshot['plus_code'] ?? null,
                'subtotal' => $m($o->subtotal_minor), 'shipping_cost' => $m($o->shipping_minor), 'discount' => $m($o->discount_minor), 'total' => $m($o->total_minor),
                'payment_method' => collect($s->payment_methods)->firstWhere('key', $o->payment_method_key)['label'] ?? $o->payment_method_key,
                'payment' => $o->payment ? ['status' => $o->payment->status, 'reference' => $o->payment->reference, 'amount' => $m($o->payment->amount_minor)] : null,
                'tracking_company' => $o->tracking_company, 'tracking_number' => $o->tracking_number, 'internal_notes' => $o->internal_notes,
                'created_at' => $o->created_at->format('Y-m-d H:i'),
                'items' => $o->items->map(fn ($i) => ['id' => $i->id, 'name' => $i->product_name, 'variant' => $i->variant_name, 'qty' => $i->qty, 'unit_price' => $m($i->unit_price_minor), 'line_total' => $m($i->line_total_minor)])->all(),
            ],
            'history' => $logs->map(fn ($l) => [
                'id' => $l->id, 'action' => $l->action, 'user' => $users[$l->user_id] ?? null, 'at' => $l->created_at?->format('Y-m-d H:i'),
                'label' => isset($l->new['status']) ? $labels[$l->new['status']] ?? $l->new['status'] : __('admin.orders.action_labels.'.str_replace('order.', '', $l->action)),
            ])->all(),
            'whatsappUrl' => WhatsApp::link($o->buyer_phone, $text),
            'canConfirm' => $o->status === 'pending_payment' && ! $o->confirmed_at,
            'canCancel' => in_array($o->status, ['pending_payment', 'paid', 'processing'], true),
            'nextStatuses' => collect(['processing' => ['shipped'], 'shipped' => ['completed'], 'completed' => ['returned']][$o->status] ?? [])->mapWithKeys(fn ($t) => [$t => $labels[$t]])->all(),
            'isCancelled' => $o->status === 'cancelled',
            'urls' => [
                'index' => route('admin.orders.index'), 'confirm' => route('admin.orders.confirm', $o->id), 'payment' => route('admin.orders.payment', $o->id),
                'status' => route('admin.orders.status', $o->id), 'tracking' => route('admin.orders.tracking', $o->id), 'cancel' => route('admin.orders.cancel', $o->id),
                'notes' => route('admin.orders.notes', $o->id),
            ],
        ]);
    }

    public function confirm(OrderWorkflow $wf, Request $request, int $id)
    {
        $o = Order::findOrFail($id);

        return $this->run(fn () => $wf->confirm($o, $request->user()), 'confirmed');
    }

    public function paymentReceived(OrderWorkflow $wf, Request $request, int $id)
    {
        $o = Order::with('payment')->findOrFail($id);
        if ($o->status === 'cancelled' || ! $o->payment) {
            return back()->withErrors(['order' => __('admin.orders.cannot_mark_paid')]);
        }

        return $this->run(fn () => $wf->markPaymentReceived($o, $request->user()), 'payment_marked');
    }

    public function status(OrderWorkflow $wf, Request $request, int $id)
    {
        $o = Order::findOrFail($id);
        $data = $request->validate(['status' => ['required', 'string', Rule::in(['shipped', 'completed', 'returned'])]]);

        return $this->run(fn () => $wf->transition($o, $data['status'], $request->user()), 'status_changed', 'status');
    }

    public function tracking(OrderWorkflow $wf, Request $request, int $id)
    {
        $o = Order::findOrFail($id);
        $data = $request->validate(['tracking_company' => ['required', 'string', 'max:60'], 'tracking_number' => ['required', 'string', 'max:60']]);
        if ($o->status === 'cancelled') {
            return back()->withErrors(['tracking_number' => __('admin.orders.tracking_cancelled')]);
        }

        return $this->run(fn () => $wf->setTracking($o, trim($data['tracking_company']), trim($data['tracking_number']), $request->user()), 'tracking_saved');
    }

    public function cancel(OrderWorkflow $wf, Request $request, int $id)
    {
        $o = Order::findOrFail($id);

        return $this->run(fn () => $wf->cancel($o, $request->user()), 'cancelled');
    }

    public function notes(Request $request, int $id)
    {
        $o = Order::findOrFail($id);
        $data = $request->validate(['internal_notes' => ['nullable', 'string', 'max:2000']]);
        $old = $o->internal_notes;
        $o->update(['internal_notes' => $data['internal_notes'] ?? null]);
        AuditLog::record('order.note_updated', $o, ['internal_notes' => $old], ['internal_notes' => $o->internal_notes]);

        return back()->with('success', __('admin.orders.note_saved'));
    }

    /** Workflow errors become field/flash errors, never a 500. */
    private function run(\Closure $fn, string $done, string $errorKey = 'order')
    {
        try {
            $fn();
        } catch (InsufficientStockException|InvalidTransitionException $e) {
            return back()->withErrors([$errorKey => $e->getMessage()]);
        }

        return back()->with('success', __("admin.orders.$done"));
    }

    private function statusLabels(): array
    {
        return collect(self::STATUSES)->mapWithKeys(fn ($s) => [$s => __("orders.status.$s")])->all();
    }
}
