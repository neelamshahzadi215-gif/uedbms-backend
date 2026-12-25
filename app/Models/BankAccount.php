<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankAccount extends Model
{
    protected $fillable = [
        'user_id', 'bank_name', 'account_title',
        'iban_encrypted', 'iban_last4', 'branch_code',
        'branch_name', 'is_verified',
    ];

    protected $hidden = ['iban_encrypted'];

    protected function casts(): array
    {
        return [
            'iban_encrypted' => 'encrypted',
            'is_verified'    => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
