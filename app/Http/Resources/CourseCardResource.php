<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseCardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
{
    return [
        'id'                     => $this->id,
        'title'                  => $this->title,
        'slug'                   => $this->slug,
        'subtitle'               => $this->subtitle,
        'thumbnail'              => $this->thumbnail,
        'level'                  => $this->level,
        'language'               => $this->language,
        'price'                  => $this->price,
        'discount_price'         => $this->discount_price,
        'selling_price'          => $this->selling_price,
        'is_free'                => $this->is_free,
        'avg_rating'             => $this->avg_rating,
        'ratings_count'          => $this->ratings_count,
        'students_count'         => $this->students_count,
        'total_lessons'          => $this->total_lessons,
        'total_duration_seconds' => $this->total_duration_seconds,
        'published_at'           => $this->published_at,
        'category'   => $this->whenLoaded('category', fn () => [
            'id' => $this->category->id, 'name' => $this->category->name, 'slug' => $this->category->slug,
        ]),
        'instructor' => $this->whenLoaded('instructor', fn () => [
            'id' => $this->instructor->id, 'name' => $this->instructor->name, 'avatar' => $this->instructor->avatar,
        ]),
        'course_id'       => $this->course_id,
    ];
}
}
