<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceReport extends Model
{
    /** reporter_hash = HMAC(IP) untuk anti-spam tanpa menyimpan IP mentah. Tidak pernah ditampilkan ke provider/publik. */
    protected $fillable = ['reporter_name', 'reason', 'description'];

    protected $hidden = ['reporter_hash'];

    protected function casts(): array
    {
        return ['status' => ReportStatus::class];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
