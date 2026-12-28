<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineOrderPayout extends Model
{
    protected $casts = ['paid_on' => 'date'];

    public function getStatementReferenceAttribute(): string
    {
        return 'Steadfast payout ' . $this->payout_reference . ' / ' . $this->bank_reference;
    }
}
