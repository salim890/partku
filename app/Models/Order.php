<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'order_number',
        'access_token',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'payment_method',
        'total_amount',
        'status',
        'shipping_method',
        'courier_name',
        'shipping_cost',
        'tracking_number',
        'return_reason',
        'payment_proof',
        'payment_proof_data',
        'paid_at',
        'packed_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
        'returned_at',
    ];

    protected $hidden = [
        'access_token',
        'payment_proof_data',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->access_token)) {
                $order->access_token = bin2hex(random_bytes(32));
            }
        });
    }

    protected $casts = [
        'paid_at'      => 'datetime',
        'packed_at'    => 'datetime',
        'shipped_at'   => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'returned_at'  => 'datetime',
    ];

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (!empty($this->payment_proof)) {
            if (str_starts_with($this->payment_proof, 'data:image/') || str_starts_with($this->payment_proof, 'http://') || str_starts_with($this->payment_proof, 'https://')) {
                return $this->payment_proof;
            }
            $cleanRel = ltrim($this->payment_proof, '/');
            if (file_exists(public_path($cleanRel))) {
                return asset($cleanRel);
            }
            $base = basename($cleanRel);
            if (file_exists(public_path('uploads/payments/' . $base))) {
                return asset('uploads/payments/' . $base);
            }
        }

        if (!empty($this->payment_proof_data) && str_starts_with($this->payment_proof_data, 'data:image/')) {
            return $this->payment_proof_data;
        }

        if (!empty($this->payment_proof)) {
            return route('order.proof.show', $this->id);
        }

        return null;
    }

    public function hasPaymentProof(): bool
    {
        return !empty($this->payment_proof) || !empty($this->payment_proof_data);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Relasi: Satu Order punya banyak OrderItem
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Relasi ke User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}