<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicCourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
   public function toArray(Request $request): array
{
    return array_merge((new CourseCardResource($this->resource))->resolve($request), [
        'description'    => $this->description,
        'what_you_learn' => $this->what_you_learn,
        'requirements'   => $this->requirements,
        'updated_at'     => $this->updated_at,
        'instructor'     => new InstructorResource($this->whenLoaded('instructor')),
        'sections'       => PublicSectionResource::collection($this->whenLoaded('sections')),
    ]);
}
}
