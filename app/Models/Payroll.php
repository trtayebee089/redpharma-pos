<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable =[
        "reference_no", "employee_id", "account_id", "user_id",
        "amount", "paying_method", "note", "created_at", "salary_month",
        "designation", "present", "absent", "holiday", "weekend",
        "total_off_day", "total_pay_day", "salary", "addition",
        "total_salary", "advance", "deduction", "total_payment"
    ];

    public function employee()
    {
    	return $this->belongsTo('App\Models\Employee');
    }

    public function account()
    {
    	return $this->belongsTo('App\Models\Account');
    }
}
