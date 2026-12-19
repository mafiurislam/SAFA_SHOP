<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'delivery_pincode',
        'delivery_area',
        'delivery_type',
        'mrp_total',
        'subtotal',
        'discount_total',
        'delivery_fee',
        'total_amount',
        'payment_method',
        'payment_status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'upi_transaction_id',
        'order_status',
        'is_seen_by_admin',
        'shiprocket_order_id',
        'shiprocket_shipment_id',
        'shiprocket_awb',
        'shiprocket_courier',
        'shiprocket_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'mrp_total' => 'float',
            'subtotal' => 'float',
            'discount_total' => 'float',
            'delivery_fee' => 'float',
            'total_amount' => 'float',
            'is_seen_by_admin' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
