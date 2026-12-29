<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'title'                => $this->title,
            'code'                 => $this->code,
            'academic_year'        => $this->academic_year,
            'exam_type'            => $this->exam_type,
            'start_date'           => $this->start_date?->toDateString(),
            'end_date'             => $this->end_date?->toDateString(),
            'application_deadline' => $this->application_deadline?->toDateString(),
            'status'               => $this->status,
            'description'          => $this->description,
            'centers_count'        => $this->whenCounted('centers'),
        ];
    }
}