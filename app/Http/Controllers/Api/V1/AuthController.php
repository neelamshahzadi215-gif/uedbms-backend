<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        return ApiResponse::success([
            'min_build_version' => (int) config('app.min_mobile_build', 1),
            'authenticated'     => (bool) $user,
            'security_posture'  => [
                'hash_driver'      => config('hashing.driver'),
                'vault_encryption' => 'AES-256',
                'token_revocation' => true,
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'cnic'     => ['required', 'regex:/^\d{5}-?\d{7}-?\d{1}$/'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'phone'    => ['required', 'string', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $cnicHash = User::hashCnic($data['cnic']);
        if (User::where('cnic_hash', $cnicHash)->exists()) {
            return ApiResponse::error('CNIC already registered.', 422);
        }

        $user = User::create([
            'name'           => $data['name'],
            'cnic_encrypted' => User::normalizeCnic($data['cnic']),
            'cnic_hash'      => $cnicHash,
            'email'          => strtolower($data['email']),
            'phone'          => $data['phone'],
            'password'       => $data['password'],
        ]);

        $otpResult = $this->otpService->issue($user->email, 'register');

        return ApiResponse::success([
            'user_id' => $user->id,
            'otp'     => $otpResult,
        ], 'Account created. Verify OTP.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cnic'     => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('cnic_hash', User::hashCnic($data['cnic']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error('Invalid CNIC or password.', 401);
        }

        $token = $user->createToken('flutter-mobile')->plainTextToken;

        return ApiResponse::success([
            'token'                => $token,
            'profile_completeness' => $user->profile_completeness,
        ], 'Login successful.');
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'google_id' => ['required', 'string'],
            'email'     => ['required', 'email'],
            'name'      => ['nullable', 'string', 'max:120'],
            'cnic'      => ['nullable', 'string'],
        ]);

        $user = User::where('google_id', $data['google_id'])
            ->orWhere('email', strtolower($data['email']))
            ->first();

        if (! $user) {
            return ApiResponse::error('Account not linked to verified CNIC.', 409, [
                'requires_cnic_link' => true,
            ]);
        }

        if (! $user->google_id) {
            if (empty($data['cnic']) || User::hashCnic($data['cnic']) !== $user->cnic_hash) {
                return ApiResponse::error('Explicit CNIC confirmation required.', 409, [
                    'requires_cnic_link' => true,
                ]);
            }
            $user->update(['google_id' => $data['google_id']]);
        }

        $token = $user->createToken('flutter-google')->plainTextToken;

        return ApiResponse::success(['token' => $token], 'Google login successful.');
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'purpose'    => ['required', 'in:register,password_reset,vault_reveal'],
            'code'       => ['required', 'digits:6'],
        ]);

        if (! $this->otpService->verify($data['identifier'], $data['purpose'], $data['code'])) {
            return ApiResponse::error('Invalid or expired OTP.', 422);
        }

        if ($data['purpose'] === 'register') {
            User::where('email', strtolower($data['identifier']))
                ->orWhere('phone', $data['identifier'])
                ->update(['email_verified_at' => now()]);
        }

        return ApiResponse::success(['verified' => true], 'OTP verified.');
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'purpose'    => ['required', 'in:register,password_reset,vault_reveal'],
        ]);

        $result = $this->otpService->issue($data['identifier'], $data['purpose']);
        if (! $result['sent']) {
            return ApiResponse::error('Please wait before resending OTP.', 429, $result);
        }

        return ApiResponse::success($result, 'OTP resent.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['cnic' => ['required', 'string']]);

        $user = User::where('cnic_hash', User::hashCnic($data['cnic']))->first();
        if (! $user) {
            return ApiResponse::error('CNIC not found.', 404);
        }

        $result = $this->otpService->issue($user->email, 'password_reset');

        return ApiResponse::success([
            'email_masked' => preg_replace('/(^.).*(@.*$)/', '$1***$2', $user->email),
            'otp'          => $result,
        ], 'Recovery OTP dispatched.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cnic'     => ['required', 'string'],
            'code'     => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user = User::where('cnic_hash', User::hashCnic($data['cnic']))->first();
        if (! $user) {
            return ApiResponse::error('CNIC not found.', 404);
        }

        if (! $this->otpService->verify($user->email, 'password_reset', $data['code'])) {
            return ApiResponse::error('Invalid or expired OTP.', 422);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        AuditLog::create([
            'user_id'       => $user->id,
            'action'        => 'password_reset_tokens_revoked',
            'ip_address'    => $request->ip(),
            'user_agent'    => substr((string) $request->userAgent(), 0, 500),
            'metadata_json' => ['revoked_all_tokens' => true],
            'created_at'    => now(),
        ]);

        return ApiResponse::success(null, 'Password reset. All sessions revoked.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logged out.');
    }
}
