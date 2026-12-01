<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInstructorRequest;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class InstructorController extends Controller
{
    // POST /api/admin/instructors
    public function store(StoreInstructorRequest $request)
    {
        $data = $request->validated();
        $hasPassword = filled($data['password'] ?? null);

        [$user, $profile] = DB::transaction(function () use ($data, $hasPassword) {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'phone'    => $data['phone'] ?? null,
                // Password na diya ho to random rakhte hain, instructor reset link se apna set karega
                'password' => Hash::make($hasPassword ? $data['password'] : Str::random(40)),
            ]);

            // role fillable me nahi h (mass-assignment se safe), isliye forceFill
            $user->forceFill([
                'role'              => 'instructor',
                'email_verified_at' => now(),
            ])->save();

            // Admin ne banaya h, to profile pehle se approved
            $profile = InstructorProfile::create([
                'user_id'      => $user->id,
                'headline'     => $data['headline'] ?? null,
                'bio'          => $data['bio'] ?? null,
                'social_links' => $data['social_links'] ?? null,
                'is_approved'  => true,
            ]);

            return [$user, $profile];
        });

        // Account ban chuka h, email fail ho to bhi 201 hi jayega aur reset_link_sent false aayega
        $linkSent = false;
        if (! $hasPassword) {
            try {
                $linkSent = Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'data' => [
                'id'           => $user->id,
                'name'         => $user->name,
                'email'        => $user->email,
                'phone'        => $user->phone,
                'role'         => $user->role,
                'is_approved'  => $profile->is_approved,
                'headline'     => $profile->headline,
                'bio'          => $profile->bio,
                'social_links' => $profile->social_links,
                'created_at'   => $user->created_at,
            ],
            'reset_link_sent' => $linkSent,
        ], 201);
    }
}