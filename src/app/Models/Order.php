<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const FULFILLMENT_STATUSES = [
        'unfulfilled' => '未発送',
        'shipped' => '発送済み',
        'delivered' => '配達完了',
        'digital_ready' => 'デジタル納品済み',
    ];

    protected $fillable = [
        'order_number',
        'stripe_session_id',
        'customer_name',
        'customer_email',
        'shipping_address',
        'subtotal_jpy',
        'shipping_jpy',
        'total_jpy',
        'payment_status',
        'fulfillment_status',
        'tracking_number',
        'download_token',
        'download_expires_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'download_expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function hasDigitalItems(): bool
    {
        return $this->items->contains(fn ($it) => $it->product_type === 'digital' && !empty($it->download_id));
    }

    public function hasPhysicalItems(): bool
    {
        return $this->items->contains(fn ($it) => $it->product_type === 'physical');
    }
}
