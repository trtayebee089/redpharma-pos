<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvancesPayment extends Model
{
    protected $fillable = [
        'employee_id', 'amount', 'payment_date', 'payment_method', 
        'note', 'status', 'created_by', 'approved_by'
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}