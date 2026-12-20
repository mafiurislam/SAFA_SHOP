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

    /**
     * Scope to orders visible/actionable in admin (COD or completed online payments).
     */
    public function scopeConfirmedForAdmin($query)
    {
        return $query->where(function ($q) {
            $q->where('payment_method', 'cod')
                ->orWhere('payment_status', 'paid');
        });
    }

    /**
     * Shared status badge and button styling metadata for admin views.
     *
     * @return array<string, array{label: string, badge: string, color: string, soft: string, icon: string}>
     */
    public static function statusPalette(): array
    {
        return [
            'pending' => [
                'label' => 'Pending',
                'badge' => 'bg-warning text-dark',
                'color' => '#d97706',
                'soft' => '#fef3c7',
                'icon' => 'schedule',
            ],
            'confirmed' => [
                'label' => 'Confirmed',
                'badge' => 'bg-primary text-white',
                'color' => '#2563eb',
                'soft' => '#dbeafe',
                'icon' => 'thumb_up',
            ],
            'packed' => [
                'label' => 'Packed',
                'badge' => 'bg-info text-dark',
                'color' => '#7c3aed',
                'soft' => '#ede9fe',
                'icon' => 'inventory_2',
            ],
            'shipped' => [
                'label' => 'Shipped',
                'badge' => 'bg-info text-white',
                'color' => '#0891b2',
                'soft' => '#cffafe',
                'icon' => 'local_shipping',
            ],
            'delivered' => [
                'label' => 'Delivered',
                'badge' => 'bg-success text-white',
                'color' => '#16a34a',
                'soft' => '#dcfce7',
                'icon' => 'check_circle',
            ],
            'cancelled' => [
                'label' => 'Cancelled',
                'badge' => 'bg-danger text-white',
                'color' => '#dc2626',
                'soft' => '#fee2e2',
                'icon' => 'cancel',
            ],
        ];
    }
}
