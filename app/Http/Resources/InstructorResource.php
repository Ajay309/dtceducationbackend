<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstructorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
  public function toArray(Request $request): array
{
    return [
        'id'             => $this->id,
        'name'           => $this->name,
        'avatar'         => $this->avatar,
        'headline'       => $this->instructorProfile?->headline,
        'bio'            => $this->instructorProfile?->bio,
        'social_links'   => $this->instructorProfile?->social_links,
        'courses_count'  => $this->whenLoaded('publishedCourses', fn () => $this->publishedCourses->count()),
        'students_count' => $this->whenLoaded('publishedCourses', fn () => (int) $this->publishedCourses->sum('students_count')),
        'courses'        => CourseCardResource::collection($this->whenLoaded('publishedCourses')),
    ];
}
}
