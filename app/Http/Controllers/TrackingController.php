<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ReviewRequest;
use App\Services\OrderTrackingService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Semua jalur yang memakai kode pesanan melewati OrderTrackingService::lookup(),
 * sehingga tebakan kode di URL pun terkena pembatasan percobaan (NFR-10).
 */
class TrackingController extends Controller
{
    public function __construct(private OrderTrackingService $tracking) {}

    public function form(): View
    {
        return view('track.form');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);

        try {
            $order = $this->tracking->lookup($data['code'], (string) $request->ip());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_code);
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        try {
            $order = $this->tracking->lookup($code, (string) $request->ip());
        } catch (BusinessRuleException $e) {
            return redirect()->route('track')->withErrors(['code' => $e->getMessage()]);
        }

        return view('orders.show', [
            'order' => $order,
            'view' => $this->tracking->publicView($order),
            'stage' => $this->tracking->stage($order),
            'bank' => config('mingle.bank'),
        ]);
    }

    public function claim(Request $request, PaymentService $payments, string $code): RedirectResponse
    {
        $order = $this->tracking->lookup($code, (string) $request->ip());
        $payments->claim($order);

        return redirect()->route('orders.show', $order->order_code)->with('status', 'Terima kasih! Admin akan memeriksa transfermu.');
    }

    public function complain(Request $request, \App\Services\ComplaintService $complaints, string $code): RedirectResponse
    {
        $data = $request->validate(['description' => ['required', 'string', 'min:10', 'max:1000']], [], ['description' => 'Komplain']);
        $order = $this->tracking->lookup($code, (string) $request->ip());
        $complaints->create($order, $data['description']);

        return redirect()->route('orders.show', $order->order_code)->with('status', 'Komplainmu terkirim. Admin akan menindaklanjuti.');
    }

    public function review(ReviewRequest $request, ReviewService $reviews, string $code): RedirectResponse
    {
        $order = $this->tracking->lookup($code, (string) $request->ip());
        $reviews->create($order, (int) $request->validated('rating'), $request->validated('comment'));

        return redirect()->route('orders.show', $order->order_code)->with('status', 'Ulasanmu terkirim. Terima kasih!');
    }
}
