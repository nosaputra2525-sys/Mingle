<?php

namespace App\Http\Controllers\Provider;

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
        $f = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_column(OrderStatus::cases(), 'value'))]]);

        $orders = $request->user()->providerProfile->orders()->with('payment')
            ->when(! empty($f['status']), fn ($q) => $q->where('status', $f['status']))
            ->latest('id')->paginate(10)->withQueryString();

        return view('provider.orders.index', ['orders' => $orders, 'status' => $f['status'] ?? null]);
    }

    public function show(Request $request, string $code): View
    {
        $order = $this->mine($request, $code)->load(['payment', 'statusLogs', 'review']);

        return view('provider.orders.show', ['order' => $order]);
    }

    public function transition(Request $request, OrderStatusService $flow, string $code): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'in:diterima,ditolak,dikerjakan,selesai'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $flow->transition($this->mine($request, $code), OrderStatus::from($data['to']), $request->user(), $data['note'] ?? null);

        return redirect()->route('provider.orders.show', $code)->with('status', 'Status pesanan diperbarui.');
    }

    /** Pesanan provider lain menghasilkan 404. Data kontak customer hanya terlihat oleh provider pemilik pesanan (BR-13). */
    private function mine(Request $request, string $code): Order
    {
        return $request->user()->providerProfile->orders()->where('order_code', strtoupper($code))->firstOrFail();
    }
}
