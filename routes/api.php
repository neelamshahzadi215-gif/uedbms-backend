<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DutyOrderController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\InvigilatorQrController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SessionCatalogController;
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

    // Signed temporary download URL for private Member 2 documents
    Route::get('/applications/{id}/documents/{docId}/download', [ApplicationController::class, 'downloadDocument'])
        ->name('api.v1.applications.documents.download')
        ->middleware('signed');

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

        // Member 2: Dashboard, Sessions, Applications & Duty Orders (M-05 to M-13)
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/sessions', [SessionCatalogController::class, 'index']);
        Route::get('/sessions/{id}/centers', [SessionCatalogController::class, 'centers']);
        Route::post('/applications', [ApplicationController::class, 'store']);
        Route::get('/applications/{id}', [ApplicationController::class, 'show']);
        Route::get('/my-duties', [DutyOrderController::class, 'myDuties']);
        Route::get('/duty-orders/{orderId}', [DutyOrderController::class, 'show']);
        Route::get('/applications/{id}/proforma', [ApplicationController::class, 'proforma']);
        Route::post('/applications/{id}/noc', [ApplicationController::class, 'uploadNoc']);
        // Member 3: Remuneration Billing, Cheque Tracker & QR Attendance
        Route::get('/duty-orders/{orderId}/claim-eligibility', [BillingController::class, 'claimEligibility']);
        Route::post('/bills', [BillingController::class, 'store']);
        Route::get('/bills', [BillingController::class, 'index']);
        Route::patch('/bills/{billId}/status', [BillingController::class, 'transitionStatus']);

        Route::post('/invigilator/roll-slip/verify', [InvigilatorQrController::class, 'verify']);
        Route::post('/invigilator/roll-slip/mark-present', [InvigilatorQrController::class, 'markPresent']);
    });
});