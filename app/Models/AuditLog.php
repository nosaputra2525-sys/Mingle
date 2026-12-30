<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat aktivitas. Jangan pernah mengirim password, token, atau secret ke $description (SRS 3.5).
     */
    public static function record(string $action, string $entityType, string|int|null $entityId, string $description, ?string $actorLabel = null, ?int $userId = null): self
    {
        $user = Auth::user();
        $log = new static;
        $log->user_id = $userId ?? $user?->getKey();
        $log->actor_label = $actorLabel ?? $user?->name ?? 'Customer';
        $log->action = Str::limit($action, 80, '');
        $log->entity_type = Str::limit($entityType, 50, '');
        $log->entity_id = $entityId === null ? null : (string) $entityId;
        $log->description = Str::limit($description, 500, '');
        $log->ip_hash = request()?->ip() ? hash_hmac('sha256', request()->ip(), (string) config('app.key')) : null;
        $log->save();

        return $log;
    }

    /** Audit log bersifat append-only. */
    public function update(array $attributes = [], array $options = []): never
    {
        throw new LogicException('Audit log tidak boleh diubah.');
    }

    public function delete(): never
    {
        throw new LogicException('Audit log tidak boleh dihapus.');
    }
}
