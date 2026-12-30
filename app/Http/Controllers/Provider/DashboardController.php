<?php

namespace App\Http\Controllers\Provider;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $profile = $request->user()->providerProfile;
        $open = [OrderStatus::Menunggu->value, OrderStatus::Diterima->value, OrderStatus::Dikerjakan->value];

        $earned = Commission::query()->where('status', 'recorded')->whereHas('order', fn ($q) => $q->where('provider_id', $profile->id));
        $reviews = Review::query()->whereHas('service', fn ($q) => $q->where('provider_id', $profile->id));

        return view('provider.dashboard', [
            'profile' => $profile,
            'activeOrders' => $profile->orders()->whereIn('status', $open)->count(),
            'readyToAccept' => $profile->orders()->where('status', OrderStatus::Menunggu->value)->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Paid->value))->count(),
            'awaitingPayment' => $profile->orders()->where('status', OrderStatus::Menunggu->value)->whereHas('payment', fn ($q) => $q->where('status', '!=', PaymentStatus::Paid->value))->count(),
            'completed' => $profile->orders()->where('status', OrderStatus::Selesai->value)->count(),
            'netTotal' => (int) (clone $earned)->sum('provider_net_amount'),
            'netMonth' => (int) (clone $earned)->where('recorded_at', '>=', now()->startOfMonth())->sum('provider_net_amount'),
            'rating' => (float) $reviews->avg('rating'),
            'ratingCount' => $reviews->count(),
            'serviceCounts' => $profile->services()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'recentOrders' => $profile->orders()->with(['payment'])->latest('id')->limit(5)->get(),
            'services' => $profile->services()->with('category')->latest('id')->limit(6)->get(),
            'recentReviews' => $reviews->with('order:id,customer_name')->latest()->limit(3)->get(),
            'statusLabels' => collect(ServiceStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s]),
        ]);
    }
}
