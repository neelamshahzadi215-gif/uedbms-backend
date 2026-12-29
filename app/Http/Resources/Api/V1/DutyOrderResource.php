<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DutyOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'order_number'    => $this->order_number,
            'duty_role'       => $this->duty_role,
            'reporting_date'  => $this->reporting_date?->toDateString(),
            'duty_start_date' => $this->duty_start_date?->toDateString(),
            'duty_end_date'   => $this->duty_end_date?->toDateString(),
            'reporting_time'  => $this->reporting_time,
            'qr_token'        => $this->qr_token,
            'status'          => $this->status,
            'issued_at'       => $this->issued_at?->toIso8601String(),
            'session'         => $this->whenLoaded('session'),
            'center'          => $this->whenLoaded('center'),
            'application'     => $this->whenLoaded('application'),
        ];
    }
}