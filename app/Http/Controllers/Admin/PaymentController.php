<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate(['status' => ['nullable', 'in:menunggu,pending,paid,failed,cancelled']]);
        $status = $f['status'] ?? 'menunggu';

        $payments = Payment::query()->with(['order.provider', 'recorder'])
            ->when($status === 'menunggu', fn ($q) => $q->where('status', PaymentStatus::Pending->value)->whereNotNull('claimed_at'), fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.payments', ['payments' => $payments, 'status' => $status, 'methods' => config('mingle.payment_methods')]);
    }

    public function verify(Request $request, PaymentService $payments, string $code): RedirectResponse
    {
        $data = $request->validate(['method' => ['required', 'string', 'max:30'], 'reference' => ['nullable', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:255']]);

        $payments->verify($this->order($code), $request->user(), $data['method'], $data['reference'] ?? null, $data['note'] ?? null);

        return back()->with('status', 'Pembayaran tercatat lunas dan komisi dihitung.');
    }

    public function fail(Request $request, PaymentService $payments, string $code): RedirectResponse
    {
        $payments->markFailed($this->order($code), $request->user(), (string) $request->input('note'));

        return back()->with('status', 'Pembayaran ditandai belum ditemukan.');
    }

    private function order(string $code): Order
    {
        return Order::query()->where('order_code', strtoupper($code))->firstOrFail();
    }
}
