<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomProductSale extends Model
{
    use HasFactory;
    
    protected $table = 'custom_product_sales';
    
    protected $fillable = [
        "sale_id", 
        "product_name", 
        "product_code", 
        "brand", 
        "qty", 
        "sale_unit_id", 
        "net_unit_price", 
        "discount", 
        "tax_rate", 
        "tax", 
        "total", 
        "imei_number"
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}
