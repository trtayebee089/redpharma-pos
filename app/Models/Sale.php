<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const WEBSITE_TYPES = ['website', 'online'];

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

    public function scopeCounterSales($query)
    {
        return $query->where(function ($query) {
            $query->whereNull('sales.sale_type')->orWhereNotIn('sales.sale_type', self::WEBSITE_TYPES);
        });
    }

    public function scopeWebsiteOrders($query)
    {
        return $query->whereIn('sales.sale_type', self::WEBSITE_TYPES);
    }

    public function scopeVisibleToStaff($query, $user)
    {
        if ($user->role_id > 2 && config('staff_access') === 'own') {
            $query->where('sales.user_id', $user->id);
        } elseif ($user->role_id > 2 && config('staff_access') === 'warehouse') {
            $query->where('sales.warehouse_id', $user->warehouse_id);
        }

        return $query;
    }

    public function needsDispatchStockReview(): bool
    {
        return !$this->stock_deducted_at && !$this->stock_reserved_at && $this->stock_dispatch_pending === null;
    }

    public static function onlineCollectedSql(): string
    {
        return 'ROUND(COALESCE((SELECT SUM(payments.amount) FROM payments WHERE payments.sale_id = sales.id), 0)'
            . ' + COALESCE((SELECT amount FROM online_order_cod_receipts WHERE sale_id = sales.id), 0), 2)';
    }

    public function courierReceipt()
    {
        return $this->hasOne(OnlineOrderCodReceipt::class);
    }

    public function onlineCollectedAmount(): float
    {
        $direct = $this->relationLoaded('payments')
            ? $this->payments->sum('amount')
            : $this->payments()->sum('amount');

        return round((float) $direct + (float) ($this->courierReceipt->amount ?? 0), 2);
    }

    public function onlinePaymentLabel(): string
    {
        $collected = $this->onlineCollectedAmount();
        if ($collected >= round((float) $this->grand_total, 2)) {
            return 'Paid';
        }

        return $collected > 0 ? 'Partial' : 'Unpaid';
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
