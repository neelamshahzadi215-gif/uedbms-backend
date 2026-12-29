<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DutyOrderResource;
use App\Models\DutyOrder;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DutyOrderController extends Controller
{
    public function myDuties(Request $request): JsonResponse
    {
        $orders = DutyOrder::with(['session:id,title,code,start_date,end_date', 'center:id,center_code,name,city,address', 'application:id,application_no,status'])
            ->where('user_id', $request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('issued_at')
            ->get();

        return ApiResponse::success([
            'duties' => DutyOrderResource::collection($orders),
        ], 'Assigned duty orders retrieved.');
    }

    public function show(Request $request, int $orderId): JsonResponse
    {
        $order = DutyOrder::with(['session', 'center', 'application'])
            ->where('user_id', $request->user()->id)
            ->find($orderId);

        if (! $order) {
            return ApiResponse::error('Duty order not found.', 404);
        }

        return ApiResponse::success([
            'duty_order' => new DutyOrderResource($order),
        ], 'Duty order details retrieved.');
    }
}