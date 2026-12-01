<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\InstructorResource;
use App\Models\User;

class InstructorController extends Controller
{
    public function show(int $id)
    {
        $instructor = User::whereIn('role', ['instructor', 'admin'])
            ->where('status', 'active')
            ->with([
                'instructorProfile',
                'publishedCourses.category:id,name,slug',
                'publishedCourses.instructor:id,name,avatar',
            ])
            ->findOrFail($id);

        return new InstructorResource($instructor);
    }
}