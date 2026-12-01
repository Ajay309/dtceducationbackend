<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // role fillable me nahi h, isliye forceCreate
        User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin@dtceducation.test',
            'password' => Hash::make('Admin@12345'),   // login ke baad badal dena
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $instructor = User::forceCreate([
            'name' => 'DTC Education',
            'email' => 'instructor@dtceducation.test',
            'password' => Hash::make('Instructor@12345'),
            'role' => 'instructor',
            'email_verified_at' => now(),
        ]);

        InstructorProfile::create([
            'user_id' => $instructor->id,
            'headline' => 'Official DTC Education instructor account',
            'is_approved' => true,
        ]);

        foreach (['Development', 'Business', 'Finance & Trading', 'Design', 'Marketing', 'Personal Development'] as $i => $name) {
            Category::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'position' => $i + 1,
            ]);
        }
    }
}