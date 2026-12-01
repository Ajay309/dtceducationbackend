<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\Course;
use App\Models\Review;

class RecalculateRating implements ShouldQueue
{
    use Queueable;

    

    /**
     * Create a new job instance.
     */
   public function __construct(public int $courseId) {}

    /**
     * Execute the job.
     */
   public function handle(): void
{
    $stats = Review::where('course_id', $this->courseId)
        ->where('status', 'visible')
        ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as average')
        ->first();

    Course::whereKey($this->courseId)->update([
        'avg_rating'    => round((float) $stats->average, 2),
        'ratings_count' => (int) $stats->total,
    ]);
}
}
