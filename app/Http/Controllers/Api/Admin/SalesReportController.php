<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'from'  => ['sometimes', 'date_format:Y-m-d'],
            'to'    => ['sometimes', 'date_format:Y-m-d'],
            'group' => ['sometimes', 'in:day,month'],
        ]);

        $to    = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();
        $from  = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : $to->copy()->subDays(29)->startOfDay();
        $group = $request->input('group', 'day');

        abort_if($to->lt($from), 422, 'The end date cannot be before the start date.');
        abort_if($from->diffInDays($to) > 731, 422, 'Please choose a range of 2 years or less.');

        $money = fn ($value) => round((float) $value, 2);

        // Sirf paid orders ginte h. paid_at se period tay hota h (order banne ki date se nahi)
        $paidOrders = fn () => DB::table('orders')
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$from, $to]);

        $paidItems = fn () => DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('courses', 'courses.id', '=', 'order_items.course_id')
            ->leftJoin('users', 'users.id', '=', 'courses.instructor_id')
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$from, $to]);

        // ---- Summary ----
        $orderTotals = $paidOrders()
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(orders.total_amount), 0) as collected, COALESCE(SUM(orders.tax_amount), 0) as tax')
            ->first();

        $itemTotals = $paidItems()
            ->selectRaw('COUNT(*) as units, COALESCE(SUM(order_items.price), 0) as gross, COALESCE(SUM(order_items.final_price - order_items.coupon_discount), 0) as revenue, COALESCE(SUM(order_items.coupon_discount), 0) as coupons')
            ->first();

        $summary = [
            'orders'    => (int) $orderTotals->orders,
            'units'     => (int) $itemTotals->units,                       // kitne courses bike
            'gross'     => $money($itemTotals->gross),                     // discount se pehle
            'discounts' => $money($itemTotals->gross - $itemTotals->revenue),   // course discount + coupon dono
            'coupons'   => $money($itemTotals->coupons),                         // isme se sirf coupon ka hissa
            'revenue'   => $money($itemTotals->revenue),                   // discount aur coupon ke baad, tax se pehle (instructor ka hisaab isi se)
            'tax'       => $money($orderTotals->tax),
            'collected' => $money($orderTotals->collected),                // customers ne kul diya
        ];

        // ---- Timeline (khali din/mahine bhi zero ke saath) ----
        $format = $group === 'month' ? '%Y-%m' : '%Y-%m-%d';

        $periodRows = $paidItems()
            ->selectRaw("DATE_FORMAT(orders.paid_at, '{$format}') as period, COUNT(DISTINCT orders.id) as orders, SUM(order_items.final_price - order_items.coupon_discount) as revenue")
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        $keys = [];
        if ($group === 'month') {
            $cursor = $from->copy()->startOfMonth();
            while ($cursor->lte($to)) {
                $keys[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
        } else {
            foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
                $keys[] = $day->format('Y-m-d');
            }
        }

        $timeline = array_map(function ($key) use ($periodRows, $money) {
            $row = $periodRows->get($key);

            return [
                'period'  => $key,
                'orders'  => (int) ($row->orders ?? 0),
                'revenue' => $money($row->revenue ?? 0),
            ];
        }, $keys);

        // ---- Course-wise ----
        $byCourse = $paidItems()
            ->groupBy('courses.id', 'courses.title', 'courses.instructor_id', 'users.name')
            ->orderByDesc(DB::raw('SUM(order_items.final_price - order_items.coupon_discount)'))
            ->get([
                'courses.id as course_id',
                'courses.title',
                'courses.instructor_id',
                'users.name as instructor_name',
                DB::raw('COUNT(*) as units'),
                DB::raw('SUM(order_items.final_price - order_items.coupon_discount) as revenue'),
            ])
            ->map(fn ($r) => [
                'course_id'       => (int) $r->course_id,
                'title'           => $r->title,
                'instructor_id'   => $r->instructor_id ? (int) $r->instructor_id : null,
                'instructor_name' => $r->instructor_name ?? 'Unknown',
                'units'           => (int) $r->units,
                'revenue'         => $money($r->revenue),
            ])
            ->values();

        // ---- Instructor-wise ----
        $byInstructor = $paidItems()
            ->groupBy('courses.instructor_id', 'users.name')
            ->orderByDesc(DB::raw('SUM(order_items.final_price - order_items.coupon_discount)'))
            ->get([
                'courses.instructor_id',
                'users.name as instructor_name',
                DB::raw('COUNT(DISTINCT courses.id) as courses'),
                DB::raw('COUNT(*) as units'),
                DB::raw('SUM(order_items.final_price - order_items.coupon_discount) as revenue'),
            ])
            ->map(fn ($r) => [
                'instructor_id'   => $r->instructor_id ? (int) $r->instructor_id : null,
                'instructor_name' => $r->instructor_name ?? 'Unknown',
                'courses'         => (int) $r->courses,
                'units'           => (int) $r->units,
                'revenue'         => $money($r->revenue),
            ])
            ->values();

        // ---- Refunds ----
        // Orders me refund ka amount alag se store nahi hota, isliye partial refund ka sahi paisa nahi nikalta.
        // Ye orders upar ke revenue me nahi ginte; yahan sirf unki ginti aur order ka total dikhta h.
        $refundRows = DB::table('orders')
            ->whereIn('status', ['refunded', 'partially_refunded'])
            ->whereBetween('paid_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $refunds = [];
        foreach (['refunded', 'partially_refunded'] as $status) {
            $row = $refundRows->get($status);
            $refunds[$status] = [
                'orders' => (int) ($row->orders ?? 0),
                'amount' => $money($row->amount ?? 0),
            ];
        }

        return response()->json([
            'range'         => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'group' => $group],
            'summary'       => $summary,
            'timeline'      => $timeline,
            'by_course'     => $byCourse,
            'by_instructor' => $byInstructor,
            'refunds'       => $refunds,
        ]);
    }
}