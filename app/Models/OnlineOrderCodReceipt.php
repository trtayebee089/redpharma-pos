<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrderCodReceipt extends Model
{
    public $timestamps = false;
    public $incrementing = false;

    protected $primaryKey = 'sale_id';
    protected $fillable = ['sale_id', 'amount', 'recorded_by', 'collected_at'];
    protected $casts = ['collected_at' => 'datetime', 'amount' => 'decimal:2'];
}
