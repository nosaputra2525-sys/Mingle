<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /** Hanya Super Admin (dibatasi di rute). Log bersifat baca-saja: tidak ada ubah/hapus lewat antarmuka. */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'aksi' => ['nullable', 'string', 'max:50'],
            'pengguna' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'dari.date_format' => 'Format tanggal awal tidak valid.',
            'sampai.date_format' => 'Format tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $q = trim((string) ($filters['q'] ?? ''));

        $logs = AuditLog::query()
            ->with('user:id,name,role')
            ->when(! empty($filters['aksi']), fn ($b) => $b->where('action', $filters['aksi']))
            ->when(! empty($filters['pengguna']), fn ($b) => $b->where('user_id', $filters['pengguna']))
            ->when(! empty($filters['dari']), fn ($b) => $b->where('created_at', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['dari'])->startOfDay()))
            ->when(! empty($filters['sampai']), fn ($b) => $b->where('created_at', '<=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['sampai'])->endOfDay()))
            ->when($q !== '', fn ($b) => $b->where('description', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters + ['aksi' => null, 'pengguna' => null, 'dari' => null, 'sampai' => null, 'q' => null],
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'users' => User::whereIn('id', AuditLog::query()->whereNotNull('user_id')->select('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
