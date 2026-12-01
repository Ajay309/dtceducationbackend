<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    $course  = $this->course;
    $lessons = $course->sections->flatMap(fn ($s) => $s->lessons);
    $total   = $lessons->count();
    $done    = $lessons->filter(fn ($l) => $l->progress->first()?->is_completed)->count();
    // last dekha hua lesson, nahi to pehla lesson
    $resume  = $lessons->firstWhere('id', $this->last_lesson_id) ?? $lessons->first();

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
        'continue_lesson' => $resume ? ['id' => $resume->id, 'title' => $resume->title] : null,
        'course'          => [
            'id'         => $course->id,
            'title'      => $course->title,
            'slug'       => $course->slug,
            'subtitle'   => $course->subtitle,
            'thumbnail'  => $course->thumbnail,
            'level'      => $course->level,
            'language'   => $course->language,
            'category'   => $course->category
                ? ['id' => $course->category->id, 'name' => $course->category->name, 'slug' => $course->category->slug]
                : null,
            'instructor' => $course->instructor
                ? ['id' => $course->instructor->id, 'name' => $course->instructor->name, 'avatar' => $course->instructor->avatar]
                : null,
            'sections'   => LearnSectionResource::collection($course->sections),
        ],
    ];
}

}
