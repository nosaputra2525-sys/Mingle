<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    /** Review hanya setelah pesanan selesai, satu per pesanan (BR-09, FR-08). */
    public function create(Order $order, int $rating, ?string $comment = null): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw new BusinessRuleException('Rating harus 1 sampai 5.');
        }

        try {
            return DB::transaction(function () use ($order, $rating, $comment) {
                $o = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

                if ($o->status !== OrderStatus::Selesai) {
                    throw new BusinessRuleException('Ulasan hanya bisa diberikan setelah pesanan selesai.');
                }
                if ($o->review()->exists()) {
                    throw new BusinessRuleException('Pesanan ini sudah diberi ulasan.');
                }

                $review = new Review(['rating' => $rating, 'comment' => $comment !== null ? mb_substr(trim($comment), 0, 1000) : null]);
                $review->forceFill(['order_id' => $o->id, 'service_id' => $o->service_id])->save();

                AuditLog::record('Beri ulasan', 'review', $o->order_code, "Rating {$rating}", 'Customer', $o->user_id);

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Pesanan ini sudah diberi ulasan.');
        }
    }
}
