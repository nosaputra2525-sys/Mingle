<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Audit log hanya-baca untuk Admin dan Superadmin (FR-32, FR-33). */
class AuditController extends Controller
{
    public function __invoke(Request $request): View
    {
        $f = $request->validate(['aksi' => ['nullable', 'string', 'max:80'], 'entitas' => ['nullable', 'string', 'max:50'], 'q' => ['nullable', 'string', 'max:100']]);

        $logs = AuditLog::query()
            ->when($f['aksi'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($f['entitas'] ?? null, fn ($q, $e) => $q->where('entity_type', $e))
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('description', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('actor_label', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->latest('id')->paginate(25)->withQueryString();

        return view('audit', [
            'logs' => $logs, 'f' => $f,
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
