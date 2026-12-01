<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $guarded = [];
    protected $casts = ['is_free_preview' => 'boolean'];
    public function section()   { return $this->belongsTo(Section::class); }
    public function resources() { return $this->hasMany(LessonResource::class); }
    public function progress()  { return $this->hasMany(LessonProgress::class); }
}
