<?php

namespace App\Http\Controllers\System;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SystemService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(SystemService $system): View
    {
        return view('system.overview', [
            'checks' => $system->health(),
            'maintenance' => SystemService::maintenance(),
            'userCounts' => User::query()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
            'inactive' => User::query()->where('is_active', false)->count(),
            'logs24h' => AuditLog::query()->where('created_at', '>=', now()->subDay())->count(),
            'failedJobs' => rescue(fn () => DB::table('failed_jobs')->count(), 0, false),
            'pendingJobs' => rescue(fn () => DB::table('jobs')->count(), 0, false),
            'roles' => Role::cases(),
        ]);
    }
}
