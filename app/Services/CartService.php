<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;

class CartService
{
    // cart ke items, har item pe available / unavailable_reason lagake
    public function items(User $user): Collection
    {
        $items = CartItem::where('user_id', $user->id)
            ->with(['course.category:id,name,slug', 'course.instructor:id,name,avatar'])
            ->latest()
            ->orderByDesc('id')
            ->get();

        $owned = Enrollment::where('user_id', $user->id)
            ->whereIn('course_id', $items->pluck('course_id')->all())
            ->pluck('status', 'course_id');

        return $items->each(function ($item) use ($owned) {
            $reason = null;

            if ($item->course->status !== 'published') {
                $reason = 'This course is no longer available.';
            } elseif ($owned->has($item->course_id)) {
                $reason = 'You already own this course.';
            } elseif ($this->toCents($item->course->selling_price) <= 0) {
                $reason = 'This course is free now. Enroll directly instead.';
            }

            $item->setAttribute('available', $reason === null);
            $item->setAttribute('unavailable_reason', $reason);
        });
    }

    // totals sirf available items ke
    public function summary(Collection $items): array
    {
        $subtotal = $total = $count = 0;

        foreach ($items as $item) {
            if (! $item->available) {
                continue;
            }
            $subtotal += $this->toCents($item->course->price);
            $total    += $this->toCents($item->course->selling_price);
            $count++;
        }

        return [
            'items_count'       => $count,
            'unavailable_count' => $items->count() - $count,
            'subtotal'          => $this->money($subtotal),
            'discount'          => $this->money($subtotal - $total),
            'total'             => $this->money($total),
            'currency'          => 'INR',
        ];
    }

    // true = naya add hua, false = pehle se cart me tha
    public function add(User $user, Course $course): bool
    {
        try {
            return CartItem::firstOrCreate(['user_id' => $user->id, 'course_id' => $course->id])->wasRecentlyCreated;
        } catch (UniqueConstraintViolationException) {
            return false;   // double-click / race
        }
    }

   public function toCents($amount): int
{
    return (int) round((float) $amount * 100);
}

public function money(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}
}