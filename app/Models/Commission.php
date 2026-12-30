<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Commission extends Model
{
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'commission_rate' => 'decimal:4',
            'commission_amount' => 'integer',
            'provider_net_amount' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
