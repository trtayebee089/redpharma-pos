<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    use HasFactory;

    protected $table = 'shipping_zones';

    protected $fillable = [
        'division',
        'district',
        'thana',
        'rate',
        'estimated_delivery',
        'is_active',
        'notes',
        'delivery_partner',
    ];
}