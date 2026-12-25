<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function issue(string $identifier, string $purpose, int $ttlMinutes = 10): array
    {
        $hashId = hash('sha256', strtolower(trim($identifier)));

        $latest = OtpCode::where('identifier_hash', $hashId)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($latest && $latest->created_at->diffInSeconds(now()) < 60) {
            $retryAfter = 60 - $latest->created_at->diffInSeconds(now());

            return ['sent' => false, 'retry_after' => $retryAfter];
        }

        $code = (string) random_int(100000, 999999);

        OtpCode::create([
            'identifier_hash' => $hashId,
            'code_hash'       => Hash::make($code),
            'purpose'         => $purpose,
            'expires_at'      => now()->addMinutes($ttlMinutes),
            'attempts'        => 0,
        ]);

        Log::info('UEDBMS OTP issued', ['purpose' => $purpose, 'otp' => $code]);

        return ['sent' => true, 'expires_in_minutes' => $ttlMinutes];
    }

    public function verify(string $identifier, string $purpose, string $code): bool
    {
        $hashId = hash('sha256', strtolower(trim($identifier)));

        $otp = OtpCode::where('identifier_hash', $hashId)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            return false;
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            return false;
        }

        $otp->update(['consumed_at' => now()]);

        return true;
    }
}
