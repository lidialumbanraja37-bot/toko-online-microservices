<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'order_number', 'status', 'total_amount', 'shipping_address', 'notes',
    ];

    public function buyer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    protected static function booted()
    {
        static::creating(function ($order) {
            $count = Order::whereDate('created_at', today())->count() + 1;
            $order->order_number = 'ORD-'.date('Ymd').'-'.str_pad($count, 4, '0', STR_PAD_LEFT);
        });
    }
}
