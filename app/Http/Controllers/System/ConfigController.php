<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\SystemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfigController extends Controller
{
    public function edit(): View
    {
        return view('system.config', ['maintenance' => SystemService::maintenance(), 'commission' => config('mingle.commission_bps') / 100]);
    }

    public function update(Request $request, SystemService $system): RedirectResponse
    {
        $system->setMaintenance($request->user(), $request->boolean('maintenance'));

        return back()->with('status', 'Konfigurasi disimpan.');
    }
}
