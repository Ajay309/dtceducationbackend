<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;





class Course extends Model
{
    protected $guarded = [];
    protected $casts = [
        'what_you_learn' => 'array',
        'requirements'   => 'array',
        'published_at'   => 'datetime',
    ];

    public function instructor()  { return $this->belongsTo(User::class, 'instructor_id'); }
    public function category()    { return $this->belongsTo(Category::class); }
    public function sections()    { return $this->hasMany(Section::class)->orderBy('position'); }
    public function lessons()     { return $this->hasManyThrough(Lesson::class, Section::class); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function reviews()     { return $this->hasMany(Review::class); }

    public function scopePublished($query) { return $query->where('status', 'published'); }

    // discount ho to wahi selling price, warna normal price
    public function getSellingPriceAttribute() { return $this->discount_price ?? $this->price; }
    public static function uniqueSlug(string $base, ?int $ignoreId = null): string
{
    $slug = $original = Str::slug($base) ?: 'course';
    $i = 2;

    while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
        $slug = $original . '-' . $i++;
    }

    return $slug;
}

public function getIsFreeAttribute(): bool
{
    return (float) $this->selling_price === 0.0;
}
}