<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = (int) $this->total_lessons;
        $done  = min((int) $this->completed_lessons, $total);

        return [
            'enrollment_id' => $this->id,
            'status'        => $this->status,
            'enrolled_at'   => $this->enrolled_at,
            'completed_at'  => $this->completed_at,
            // phone ya payment details instructor ko nahi dikhte
            'student'       => [
                'id'     => $this->user->id,
                'name'   => $this->user->name,
                'email'  => $this->user->email,
                'avatar' => $this->user->avatar,
            ],
            'progress'      => [
                'completed_lessons' => $done,
                'total_lessons'     => $total,
                'percent'           => $total > 0 ? (int) round($done / $total * 100) : 0,
            ],
            'last_lesson'   => $this->lastLesson
                ? ['id' => $this->lastLesson->id, 'title' => $this->lastLesson->title]
                : null,
        ];
    }
}