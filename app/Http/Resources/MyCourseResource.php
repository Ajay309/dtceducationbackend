<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MyCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    $total = (int) $this->course->total_lessons;
    $done  = min((int) $this->completed_lessons, $total);

    return [
        'enrollment_id'   => $this->id,
        'enrolled_at'     => $this->enrolled_at,
        'completed_at'    => $this->completed_at,
        'has_started'     => $this->last_lesson_id !== null,
        'progress'        => [
            'completed_lessons' => $done,
            'total_lessons'     => $total,
            'percent'           => $total > 0 ? (int) round($done / $total * 100) : 0,
        ],
        // null = abhi shuru nahi kiya
        'continue_lesson' => $this->lastLesson
            ? ['id' => $this->lastLesson->id, 'title' => $this->lastLesson->title]
            : null,
        'course'          => new CourseCardResource($this->course),
        'course_id'       => $this->course_id,
    ];
}

}
