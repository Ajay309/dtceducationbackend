<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;   // top pe import add karo


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;   // HasApiTokens add kiya

    // role/status jaan-boojh ke fillable me nahi h (mass-assignment se safe)
    protected $fillable = ['name', 'email', 'phone', 'password', 'avatar'];

    public function instructorProfile() { return $this->hasOne(InstructorProfile::class); }
    public function courses()     { return $this->hasMany(Course::class, 'instructor_id'); }
    public function enrollments() { return $this->hasMany(Enrollment::class); }
    public function cartItems()   { return $this->hasMany(CartItem::class); }
    public function orders()      { return $this->hasMany(Order::class); }

    public function isAdmin(): bool      { return $this->role === 'admin'; }
    public function isInstructor(): bool { return $this->role === 'instructor'; }

    public function publishedCourses()
{
    return $this->hasMany(Course::class, 'instructor_id')
        ->where('status', 'published')
        ->orderByDesc('students_count');
}

public function wishlistCourses()
{
    return $this->belongsToMany(Course::class, 'wishlists')->withTimestamps();
}

public function getAvatarUrlAttribute(): ?string
{
    if (! $this->avatar) {
        return null;
    }

    return str_starts_with($this->avatar, 'http') ? $this->avatar : asset('storage/' . $this->avatar);
}
}


