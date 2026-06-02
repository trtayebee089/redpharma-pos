<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rider extends Model
{
    use HasFactory;

    protected $table = 'riders';

    protected $fillable = [
        'full_name',
        'phone',
        'nid',
        'address',
        'emergency_contact',
        'status',
        'completed_orders',
        'canceled_orders',
    ];
}