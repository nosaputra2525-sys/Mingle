<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportingService $reports): View
    {
        return view('admin.dashboard', [
            'all' => $reports->summary(),
            'month' => $reports->summary(now()->startOfMonth()),
            'series' => $reports->daily(14),
            'recent' => Order::query()->with('payment')->latest('id')->limit(6)->get(),
        ]);
    }
}
