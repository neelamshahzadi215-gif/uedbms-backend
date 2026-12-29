<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DutyApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'application_no'   => $this->application_no,
            'status'           => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at'     => $this->submitted_at?->toIso8601String(),
            'reviewed_at'      => $this->reviewed_at?->toIso8601String(),
            'snapshot'         => $this->snapshot_json,
            'session'          => $this->whenLoaded('session'),
            'center'           => $this->whenLoaded('center'),
            'vacancy'          => $this->whenLoaded('vacancy'),
            'documents'        => $this->whenLoaded('documents'),
            'duty_order'       => $this->whenLoaded('dutyOrder'),
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}