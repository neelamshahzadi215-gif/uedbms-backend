<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()
            ->notifications()
            ->latest('id')
            ->paginate(20);

        return ApiResponse::success($items);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();
        if (! $notification) {
            return ApiResponse::error('Notification not found.', 404);
        }

        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return ApiResponse::success(['id' => $notification->id, 'read_at' => $notification->read_at]);
    }

    public function registerFcmToken(Request $request): JsonResponse
    {
        $data = $request->validate(['fcm_token' => ['required', 'string', 'max:512']]);

        $request->user()->update(['fcm_token' => $data['fcm_token']]);

        return ApiResponse::success(null, 'FCM token registered.');
    }
}
