<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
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
        'description'            => $this->description,
        'what_you_learn'         => $this->what_you_learn,
        'requirements'           => $this->requirements,
        'level'                  => $this->level,
        'language'               => $this->language,
        'thumbnail'              => $this->thumbnail,
        'price'                  => $this->price,
        'discount_price'         => $this->discount_price,
        'selling_price'          => $this->selling_price,
        'status'                 => $this->status,
        'rejection_reason'       => $this->rejection_reason,
        'total_lessons'          => $this->total_lessons,
        'total_duration_seconds' => $this->total_duration_seconds,
        'students_count'         => $this->students_count,
        'avg_rating'             => $this->avg_rating,
        'ratings_count'          => $this->ratings_count,
        'published_at'           => $this->published_at,
        'created_at'             => $this->created_at,
        'category'               => new CategoryResource($this->whenLoaded('category')),
        'sections'               => SectionResource::collection($this->whenLoaded('sections')),
        'instructor'             => new UserResource($this->whenLoaded('instructor')),   // <- nayi line
        'meta_title'             => $this->meta_title,
        'meta_description'       => $this->meta_description,
    ];
}

}
