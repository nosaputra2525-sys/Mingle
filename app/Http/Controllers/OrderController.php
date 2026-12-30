<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Service;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function create(Request $request, string $slug): View
    {
        $service = Service::findPublishedBySlug($slug)->load('provider');
        $user = $request->user();

        // Customer yang login: formulir terisi dari akunnya. Tamu mengisi sendiri.
        $defaults = $user?->hasRole(\App\Enums\Role::Customer)
            ? ['customer_name' => $user->name, 'customer_email' => $user->email, 'customer_contact' => $user->phone]
            : [];

        return view('orders.create', compact('service', 'defaults'));
    }

    public function store(StoreOrderRequest $request, OrderService $orders, string $slug): RedirectResponse
    {
        $service = Service::findPublishedBySlug($slug);
        $order = $orders->create($service, $request->validated(), $request->user());

        return redirect()->route('orders.show', $order->order_code)->with('created', true);
    }
}
