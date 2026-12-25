<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'cnic_encrypted', 'cnic_hash', 'email', 'phone',
        'password', 'bps_scale', 'designation', 'college_name',
        'profile_photo_path', 'google_id', 'phone_verified_at',
        'profile_completeness', 'fcm_token',
    ];

    protected $hidden = ['password', 'remember_token', 'cnic_encrypted', 'cnic_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'phone_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'cnic_encrypted'       => 'encrypted',
            'profile_completeness' => 'integer',
        ];
    }

    public static function normalizeCnic(string $cnic): string
    {
        return preg_replace('/\D/', '', $cnic) ?? '';
    }

    public static function hashCnic(string $cnic): string
    {
        return hash('sha256', self::normalizeCnic($cnic));
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(BankAccount::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
