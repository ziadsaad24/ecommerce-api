<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected  $fillable = [
        'user_id',
        'total',
        'status',
        'shipping_address',
        'shipping_name',
        'shipping_phone',
        'shipping_state',
        'shipping_city',
        'shipping_zip',
        'shipping_country',
        'subtotal',
        'tax',
        'shipping_cost',
        'payment_method',
        'payment_status',
        'order_number',
        'notes',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
    public static function generateOrderNumber()
    {
        $year = date('Y');
        $randomNumber =strtoupper(substr(uniqid(),-6)); // generate a random 6 character string
        return "ORD-{$year}-{$randomNumber}";
    }
}
