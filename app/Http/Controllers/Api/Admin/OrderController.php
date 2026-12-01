<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminOrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'paid', 'failed', 'refunded', 'partially_refunded'])],
            'q' => ['sometimes', 'string', 'max:100'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $orders = Order::with(['user:id,name,email', 'items.course:id,title'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->q;
                $q->where(function ($w) use ($term) {
                    $w->where('razorpay_order_id', 'like', "%{$term}%")
                        ->orWhere('razorpay_payment_id', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u
                            ->where('email', 'like', "%{$term}%")
                            ->orWhere('name', 'like', "%{$term}%"));

                    if (ctype_digit($term)) {
                        $w->orWhere('id', (int) $term);
                    }
                });
            })
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return AdminOrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        $order->load(['user:id,name,email', 'items.course:id,title']);

        return new AdminOrderResource($order);
    }
}