<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyServiceLine extends Model
{
    protected $fillable = [
        'duty_order_id',
        'user_id',
        'service_code',
        'description',
        'units',
        'rate',
        'amount',
        'verification_status',
        'remuneration_bill_id',
        'locked_at',
    ];

    protected $casts = [
        'units'     => 'float',
        'rate'      => 'float',
        'amount'    => 'float',
        'locked_at' => 'datetime',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(RemunerationBill::class, 'remuneration_bill_id');
    }
}
