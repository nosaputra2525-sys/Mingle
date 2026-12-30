<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class OrderService
{
    /** Satu-satunya definisi aturan form pesanan (dipakai juga oleh FormRequest di batch 4). */
    public static function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'customer_contact' => ['required', 'string', 'regex:/^[0-9+\- ]{9,16}$/'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'job_details' => ['required', 'string', 'min:10', 'max:2000'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * Buat pesanan. Harga, judul, provider, status, dan kode SELALU diambil/dibuat server,
     * bukan dari input (BR-06, BR-07). $data hanya boleh memuat field pada rules().
     */
    public function create(Service $service, array $data, ?User $customer = null): Order
    {
        if (SystemService::maintenance()) {
            throw new BusinessRuleException('Pemesanan sementara dinonaktifkan karena pemeliharaan sistem. Coba lagi nanti.');
        }

        $input = Validator::make(Arr::only($data, array_keys(self::rules())), self::rules())->validate();

        return DB::transaction(function () use ($service, $input, $customer) {
            // Muat ulang dari database lewat scope published(): harga dan ketersediaan paling baru.
            $fresh = Service::query()->published()->whereKey($service->getKey())->first();
            if (! $fresh) {
                throw new BusinessRuleException('Jasa ini tidak tersedia untuk dipesan.');
            }

            $linked = $customer && $customer->role === Role::Customer && $customer->hasVerifiedEmail();

            $order = new Order(Arr::only($input, ['customer_name', 'customer_contact', 'customer_email', 'job_details', 'deadline']));
            $order->customer_email = mb_strtolower(trim($input['customer_email']));
            $order->forceFill([
                'order_code' => $this->uniqueCode(),
                'service_id' => $fresh->id,
                'provider_id' => $fresh->provider_id,
                'user_id' => $linked ? $customer->id : null,
                'service_title' => $fresh->title,
                'price' => $fresh->price,
                'status' => OrderStatus::Menunggu,
            ])->save();

            (new Payment)->forceFill([
                'order_id' => $order->id,
                'amount' => $order->price,
                'status' => PaymentStatus::Pending,
            ])->save();

            $label = $linked ? $customer->name : 'Customer';
            $order->recordStatus('menunggu', $linked ? $customer : null, $label, 'Pesanan dibuat');
            AuditLog::record('Buat pesanan', 'order', $order->order_code, "Pesanan jasa {$order->service_title}", $label, $linked ? $customer->id : null);

            return $order;
        });
    }

    private function uniqueCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = OrderCodeGenerator::make();
            if (! Order::query()->where('order_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode pesanan unik.');
    }
}
