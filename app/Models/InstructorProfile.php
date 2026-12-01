<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstructorProfile extends Model
{
    protected $guarded = [];
    protected $casts = ['social_links' => 'array', 'is_approved' => 'boolean'];
    public function user() { return $this->belongsTo(User::class); }
}
