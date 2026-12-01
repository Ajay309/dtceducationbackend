<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
   public function toArray(Request $request): array
{
    return [
        'id'           => $this->id,
        'course_id'    => $this->course_id,
        'status'       => $this->status,
        'enrolled_at'  => $this->enrolled_at,
        'completed_at' => $this->completed_at,
        'course'       => new CourseCardResource($this->whenLoaded('course')),
    ];
}
}
