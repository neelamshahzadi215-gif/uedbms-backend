<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    private function maskCnic(?string $cnic): ?string
    {
        if (! $cnic) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $cnic) ?? '';

        return strlen($digits) === 13
            ? substr($digits, 0, 5).'-•••••••-'.substr($digits, -1)
            : '•••••';
    }

    private function recalculateCompleteness($user): int
    {
        $score = 0;
        if ($user->name && $user->phone && $user->profile_photo_path) {
            $score += 34;
        }
        if ($user->bps_scale && $user->designation && $user->college_name) {
            $score += 33;
        }
        if ($user->bankAccount) {
            $score += 33;
        }

        $user->update(['profile_completeness' => $score]);

        return $score;
    }

    public function wizard(Request $request): JsonResponse
    {
        $user = $request->user()->load('bankAccount');
        $completeness = $this->recalculateCompleteness($user);

        return ApiResponse::success([
            'profile_completeness' => $completeness,
            'steps'                => [
                'personal' => (bool) ($user->name && $user->phone && $user->profile_photo_path),
                'service'  => (bool) ($user->bps_scale && $user->designation && $user->college_name),
                'bank'     => (bool) $user->bankAccount,
            ],
        ]);
    }

    public function updatePersonal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:25'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        $user = $request->user();
        $path = $user->profile_photo_path;

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store("avatars/{$user->id}", 'local');
        }

        $user->update([
            'name'               => $data['name'],
            'phone'              => $data['phone'],
            'profile_photo_path' => $path,
        ]);

        $this->recalculateCompleteness($user->fresh('bankAccount'));

        return ApiResponse::success(['profile_completeness' => $user->profile_completeness], 'Personal profile saved.');
    }

    public function updateService(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bps_scale'    => ['required', 'string', 'max:10'],
            'designation'  => ['required', 'string', 'max:120'],
            'college_name' => ['required', 'string', 'max:180'],
        ]);

        $user = $request->user();
        $user->update($data);
        $this->recalculateCompleteness($user->fresh('bankAccount'));

        return ApiResponse::success(['profile_completeness' => $user->profile_completeness], 'Service details saved.');
    }

    public function updateBank(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bank_name'     => ['required', 'string', 'max:120'],
            'account_title' => ['required', 'string', 'max:150'],
            'iban'          => ['required', 'regex:/^PK\d{2}[A-Z0-9]{20}$/'],
            'branch_code'   => ['nullable', 'string', 'max:30'],
            'branch_name'   => ['nullable', 'string', 'max:150'],
        ]);

        $iban = strtoupper(preg_replace('/\s+/', '', $data['iban']) ?? '');
        if (! $this->isValidIbanMod97($iban)) {
            return ApiResponse::error('Invalid Pakistani IBAN checksum.', 422);
        }

        $user = $request->user();
        BankAccount::updateOrCreate(
            ['user_id' => $user->id],
            [
                'bank_name'      => $data['bank_name'],
                'account_title'  => $data['account_title'],
                'iban_encrypted' => $iban,
                'iban_last4'     => substr($iban, -4),
                'branch_code'    => $data['branch_code'] ?? null,
                'branch_name'    => $data['branch_name'] ?? null,
            ]
        );

        $this->recalculateCompleteness($user->fresh('bankAccount'));

        return ApiResponse::success([
            'iban_masked'          => 'PK•••••••••'.substr($iban, -4),
            'profile_completeness' => $user->profile_completeness,
        ], 'Bank details encrypted and saved.');
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('bankAccount');

        return ApiResponse::success([
            'id'                   => $user->id,
            'name'                 => $user->name,
            'email'                => $user->email,
            'phone'                => $user->phone,
            'cnic_masked'          => $this->maskCnic($user->cnic_encrypted),
            'bps_scale'            => $user->bps_scale,
            'designation'          => $user->designation,
            'college_name'         => $user->college_name,
            'profile_completeness' => $user->profile_completeness,
            'bank_account'         => $user->bankAccount ? [
                'bank_name'     => $user->bankAccount->bank_name,
                'account_title' => $user->bankAccount->account_title,
                'iban_masked'   => 'PK•••••••••'.$user->bankAccount->iban_last4,
                'is_verified'   => $user->bankAccount->is_verified,
            ] : null,
        ]);
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        $user = $request->user();
        $path = $request->file('photo')->store("avatars/{$user->id}", 'local');
        $user->update(['profile_photo_path' => $path]);

        return ApiResponse::success(['photo_stored' => true], 'Profile photo updated.');
    }

    public function revealVault(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['nullable', 'string'],
            'otp_code' => ['nullable', 'digits:6'],
        ]);

        $user = $request->user()->load('bankAccount');

        $verified = false;
        if (! empty($data['password']) && Hash::check($data['password'], $user->password)) {
            $verified = true;
        } elseif (! empty($data['otp_code']) && $this->otpService->verify($user->email, 'vault_reveal', $data['otp_code'])) {
            $verified = true;
        }

        if (! $verified) {
            return ApiResponse::error('Re-authentication failed.', 403);
        }

        AuditLog::create([
            'user_id'       => $user->id,
            'action'        => 'vault_revealed',
            'ip_address'    => $request->ip(),
            'user_agent'    => substr((string) $request->userAgent(), 0, 500),
            'metadata_json' => ['fields' => ['cnic', 'iban']],
            'created_at'    => now(),
        ]);

        return ApiResponse::success([
            'cnic' => $user->cnic_encrypted,
            'iban' => $user->bankAccount?->iban_encrypted,
        ], 'Vault unlocked for single view.');
    }

    private function isValidIbanMod97(string $iban): bool
    {
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = '';
        for ($i = 0; $i < strlen($rearranged); $i++) {
            $ch = $rearranged[$i];
            $numeric .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
        }

        $mod = 0;
        for ($i = 0; $i < strlen($numeric); $i++) {
            $mod = ($mod * 10 + (int) $numeric[$i]) % 97;
        }

        return $mod === 1;
    }
}
