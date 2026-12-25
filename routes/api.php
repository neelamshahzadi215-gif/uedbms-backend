<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Middleware\AuditLogMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // M-01, M-02, M-03, M-19
    Route::get('/app/bootstrap', [AuthController::class, 'bootstrap']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/auth/google', [AuthController::class, 'googleLogin']);
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);
    Route::post('/auth/otp/resend', [AuthController::class, 'resendOtp']);
    Route::post('/auth/password/forgot', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/password/reset', [AuthController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // M-04 Profile Wizard
        Route::get('/profile/wizard', [ProfileController::class, 'wizard']);
        Route::put('/profile/personal', [ProfileController::class, 'updatePersonal']);
        Route::put('/profile/service', [ProfileController::class, 'updateService']);
        Route::put('/profile/bank', [ProfileController::class, 'updateBank']);

        // M-18 Profile & Vault
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::post('/profile/photo', [ProfileController::class, 'updatePhoto']);
        Route::post('/profile/vault/reveal', [ProfileController::class, 'revealVault'])
            ->middleware(AuditLogMiddleware::class.':vault_reveal');

        // M-17 Notifications & FCM
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/devices/fcm-token', [NotificationController::class, 'registerFcmToken']);
    });
});
