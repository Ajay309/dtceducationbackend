<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'role' => ['sometimes', Rule::in(['student', 'instructor', 'admin'])],
            'blocked' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $users = User::query()
            ->withCount([
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
                'enrollments',
            ])
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('blocked'), fn ($q) => $q->where('is_blocked', $request->boolean('blocked')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->q;
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return AdminUserResource::collection($users);
    }

    public function updateStatus(Request $request, User $user)
    {
        $request->validate(['blocked' => ['required', 'boolean']]);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'You cannot block your own account.'], 422);
        }

        if ($user->role === 'admin') {
            return response()->json(['message' => 'Admin accounts cannot be blocked.'], 422);
        }

        $blocked = $request->boolean('blocked');

        $user->forceFill(['is_blocked' => $blocked])->save();

        if ($blocked) {
            $user->tokens()->delete(); // purane login turant invalid
        }

        return new AdminUserResource($user);
    }
}