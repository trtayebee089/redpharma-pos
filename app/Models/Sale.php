<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable =[
        "reference_no", "user_id", "cash_register_id", "table_id", "queue", "customer_id", "warehouse_id", "biller_id", "item", "total_qty", "total_discount", "total_tax", "total_price", "order_tax_rate", "order_tax", "order_discount_type", "order_discount_value", "order_discount", "coupon_id", "coupon_discount", "shipping_cost", "grand_total", "currency_id", "exchange_rate", "sale_status", "payment_status", "billing_name", "billing_phone", "billing_email", "billing_address", "billing_city", "billing_state", "billing_country", "billing_zip", "shipping_name", "shipping_phone", "shipping_email", "shipping_address", "shipping_city", "shipping_state","shipping_country","shipping_zip", "sale_type", "paid_amount", "document", "sale_note", "staff_note", "created_at", "woocommerce_order_id", "stock_reserved_at", "stock_reserved_by", "stock_released_at", "stock_released_by", "stock_deducted_at", "stock_deducted_by", "stock_returned_at", "stock_returned_by"
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'stock_reserved_at',
        'stock_released_at',
        'stock_deducted_at',
        'stock_returned_at',
    ];

    public function products()
    {
        return $this->belongsToMany('App\Models\Product', 'product_sales');
    }

    public function productSales()
    {
        return $this->belongsToMany('App\Models\Product', 'product_sales')->withPivot(['qty', 'net_unit_price', 'discount', 'total']);
    }

    public function biller()
    {
        return $this->belongsTo('App\Models\Biller');
    }

    public function customer()
    {
        return $this->belongsTo('App\Models\Customer');
    }

    public function warehouse()
    {
        return $this->belongsTo('App\Models\Warehouse');
    }

    public function table()
    {
        return $this->belongsTo('App\Models\Table');
    }

    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    public function currency()
    {
        return $this->belongsTo('App\Models\Currency');
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    public function saleWarrantyGuarantees(): HasMany
    {
        return $this->hasMany(SaleWarrantyGuarantee::class);
    }

    public function tracking()
    {
        return $this->hasOne(\App\Models\OrderTracking::class, 'sale_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'sale_id', 'id');
    }

    public function returns()
    {
        return $this->hasMany(Returns::class, 'sale_id', 'id');
    }

    public function rewardPointUsage()
    {
        return $this->hasOne(RewardPointUsage::class, 'order_id', 'id');
    }
}
