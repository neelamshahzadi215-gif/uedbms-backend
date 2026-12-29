<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RemunerationBill extends Model
{
    protected $fillable = [
        'bill_number',
        'duty_order_id',
        'user_id',
        'gross_amount',
        'tax_rate',
        'withholding_tax',
        'net_payable',
        'status',
        'submitted_at',
        'verified_at',
        'approved_at',
    ];

    protected $casts = [
        'gross_amount'    => 'float',
        'tax_rate'        => 'float',
        'withholding_tax' => 'float',
        'net_payable'     => 'float',
        'submitted_at'    => 'datetime',
        'verified_at'     => 'datetime',
        'approved_at'     => 'datetime',
    ];

    public function serviceLines(): HasMany
    {
        return $this->hasMany(DutyServiceLine::class);
    }

    public function chequeDisbursement(): HasOne
    {
        return $this->hasOne(ChequeDisbursement::class);
    }
}
