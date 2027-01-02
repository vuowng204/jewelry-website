<?php

namespace App\Models;

use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Notifications\OrderConfirmed;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'order_code', 'user_id', 'checkout_token',
        'customer_name', 'customer_email', 'customer_phone',
        'customer_address', 'customer_note', 'discount_amount', 'coupon_code', 'shipping_fee',
        'total_amount', 'payment_method', 'payment_status', 'paid_at',
        'payment_transaction_id', 'status', 'confirmed_at', 'shipped_at',
        'completed_at', 'cancelled_at', 'cancel_reason', 'admin_note',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:0',
        'shipping_fee' => 'decimal:0',
        'total_amount' => 'decimal:0',
        'paid_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(function (Order $order): void {
            if ($order->wasChanged('status') && $order->status === 'confirmed') {
                $order->user?->notify(new OrderConfirmed($order));
            }
        });
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === OrderStatus::Pending->value
            && $this->payment_status !== PaymentStatus::Paid->value;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getSubtotalAttribute(): int
    {
        return $this->items->sum('line_total');
    }

    public static function buildVietQrUrl(int $amount, string $addInfo = ''): ?string
    {
        $bankId = config('checkout.vietqr.bank_id');
        $accountNo = config('checkout.vietqr.account_no');

        if (blank($bankId) || blank($accountNo)) {
            return null;
        }

        $template = config('checkout.vietqr.template', 'compact2');
        $query = http_build_query(array_filter([
            'amount' => $amount > 0 ? $amount : null,
            'addInfo' => $addInfo !== '' ? $addInfo : null,
            'accountName' => config('checkout.vietqr.account_name'),
        ]));

        return "https://img.vietqr.io/image/{$bankId}-{$accountNo}-{$template}.png".($query !== '' ? '?'.$query : '');
    }

    public function vietQrUrl(): ?string
    {
        return self::buildVietQrUrl((int) $this->total_amount, $this->order_code);
    }
}
