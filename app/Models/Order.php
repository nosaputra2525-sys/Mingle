<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /**
     * Hanya data yang diisi customer. order_code, price, status, provider_id, user_id
     * selalu diisi server (OrderService, batch 3) agar harga tidak bisa dimanipulasi.
     */
    protected $fillable = ['customer_name', 'customer_contact', 'customer_email', 'job_details', 'deadline'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'deadline' => 'date',
            'price' => 'integer',
        ];
    }

    /** URL memakai kode acak, bukan ID database (SRS 14.5). */
    public function getRouteKeyName(): string
    {
        return 'order_code';
    }

    /** Tambah satu baris riwayat status (SRS 6.7). */
    public function recordStatus(string $status, ?User $actor, string $actorLabel, ?string $note = null): OrderStatusLog
    {
        $log = new OrderStatusLog(['status' => $status, 'actor_label' => $actorLabel, 'note' => $note]);
        $log->order_id = $this->getKey();
        $log->changed_by = $actor?->getKey();
        $log->save();

        return $log;
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function commission(): HasOne
    {
        return $this->hasOne(Commission::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
