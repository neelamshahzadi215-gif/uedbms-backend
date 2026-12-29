<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChequeDisbursement extends Model
{
    protected $fillable = [
        'remuneration_bill_id',
        'cheque_number',
        'bank_name',
        'amount',
        'status',
        'issued_at',
        'disbursed_at',
    ];

    protected $casts = [
        'amount'       => 'float',
        'issued_at'    => 'datetime',
        'disbursed_at' => 'datetime',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(RemunerationBill::class, 'remuneration_bill_id');
    }
}
