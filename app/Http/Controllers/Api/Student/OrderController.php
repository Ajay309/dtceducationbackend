<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded', 'partially_refunded'])],
        ]);

        $orders = $request->user()->orders()
            ->with('items.course:id,title,slug,thumbnail')
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(10);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $order)
    {
        // sirf apni order; dusre ka ID dene pe 404 (existence leak nahi hota)
        $order = $request->user()->orders()
            ->with('items.course:id,title,slug,thumbnail')
            ->findOrFail($order);

        return new OrderResource($order);
    }
}