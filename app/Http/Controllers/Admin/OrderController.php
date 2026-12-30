<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'in:'.implode(',', array_column(OrderStatus::cases(), 'value'))],
            'bayar' => ['nullable', 'in:pending,paid,failed,cancelled'],
        ]);

        $orders = Order::query()->with(['payment', 'provider'])
            ->when($f['q'] ?? null, fn ($q, $term) => $q->where('order_code', 'like', '%'.addcslashes(strtoupper(trim($term)), '%_\\').'%'))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['bayar'] ?? null, fn ($q, $s) => $q->whereHas('payment', fn ($p) => $p->where('status', $s)))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.orders.index', ['orders' => $orders, 'f' => $f]);
    }

    public function show(string $code): View
    {
        $order = Order::query()->with(['payment.recorder', 'commission', 'provider', 'statusLogs', 'review', 'complaints'])->where('order_code', strtoupper($code))->firstOrFail();

        return view('admin.orders.show', compact('order'));
    }

    public function cancel(Request $request, OrderStatusService $flow, string $code): RedirectResponse
    {
        $order = Order::query()->where('order_code', strtoupper($code))->firstOrFail();
        $flow->transition($order, OrderStatus::Dibatalkan, $request->user(), (string) $request->input('note'));

        return back()->with('status', 'Pesanan dibatalkan.');
    }
}
