<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $coupons = Coupon::query()
            ->when($request->filled('q'), fn ($q) => $q->where('code', 'like', '%' . Str::upper(trim($request->input('q'))) . '%'))
            ->when($request->input('status') === 'active', fn ($q) => $q
                ->where('is_active', true)
                ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($request->input('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->input('status') === 'expired', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))
            ->latest('id')
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 100));

        return CouponResource::collection($coupons);
    }

    public function store(CouponRequest $request)
    {
        $coupon = Coupon::create($request->validated());

        return (new CouponResource($coupon))->response()->setStatusCode(201);
    }

    // Purane orders par asar nahi padta, kyunki order me coupon ki copy (code aur discount) rakhi jaati h
    public function update(CouponRequest $request, Coupon $coupon)
    {
        $coupon->update($request->validated());

        return new CouponResource($coupon->fresh());
    }

    public function destroy(Coupon $coupon)
    {
        if ($coupon->used_count > 0 || $coupon->redemptions()->exists()) {
            return response()->json(['message' => 'This coupon has been used on orders. Deactivate it instead of deleting it.'], 409);
        }

        $coupon->delete();

        return response()->noContent();
    }
}