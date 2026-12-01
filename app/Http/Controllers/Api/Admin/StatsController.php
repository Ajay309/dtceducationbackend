<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $now = now();
        $today = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $from30 = $now->copy()->subDays(29)->startOfDay();

        $roles = User::selectRaw('role, COUNT(*) as c')->groupBy('role')->pluck('c', 'role');
        $courses = Course::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $orders = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        // Revenue: sirf paid orders, paise me exact sum
        $paise = fn ($q) => (int) $q->sum(DB::raw('ROUND(total_amount * 100)'));
        $paid = fn () => Order::where('status', 'paid');

        // Last 30 din ka daily revenue (khali din 0 ke saath)
        $rows = Order::where('status', 'paid')
            ->where('paid_at', '>=', $from30)
            ->selectRaw('DATE(paid_at) as d, COUNT(*) as orders, COALESCE(SUM(ROUND(total_amount * 100)), 0) as paise')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $byDay = [];
        for ($i = 0; $i < 30; $i++) {
            $date = $from30->copy()->addDays($i)->toDateString();
            $row = $rows->get($date);
            $byDay[] = [
                'date' => $date,
                'orders' => $row ? (int) $row->orders : 0,
                'revenue' => $this->inr($row ? (int) $row->paise : 0),
            ];
        }

        // Top 5 courses by revenue
        $top = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'paid')
            ->groupBy('order_items.course_id')
            ->selectRaw('order_items.course_id, COUNT(*) as sales, COALESCE(SUM(ROUND(order_items.final_price * 100)), 0) as paise')
            ->orderByDesc('paise')
            ->limit(5)
            ->get();

        $titles = Course::whereIn('id', $top->pluck('course_id'))->pluck('title', 'id');

        return response()->json(['data' => [
            'users' => [
                'total' => (int) $roles->sum(),
                'students' => (int) ($roles['student'] ?? 0),
                'instructors' => (int) ($roles['instructor'] ?? 0),
                'admins' => (int) ($roles['admin'] ?? 0),
                'blocked' => User::where('is_blocked', true)->count(),
                'new_last_30_days' => User::where('created_at', '>=', $from30)->count(),
            ],
            'courses' => [
                'published' => (int) ($courses['published'] ?? 0),
                'pending_review' => (int) ($courses['pending_review'] ?? 0),
                'draft' => (int) ($courses['draft'] ?? 0),
                'rejected' => (int) ($courses['rejected'] ?? 0),
                'archived' => (int) ($courses['archived'] ?? 0),
            ],
            'orders' => [
                'paid' => (int) ($orders['paid'] ?? 0),
                'pending' => (int) ($orders['pending'] ?? 0),
                'failed' => (int) ($orders['failed'] ?? 0),
            ],
            'revenue' => [
                'currency' => 'INR',
                'total' => $this->inr($paise($paid())),
                'today' => $this->inr($paise($paid()->where('paid_at', '>=', $today))),
                'this_month' => $this->inr($paise($paid()->where('paid_at', '>=', $monthStart))),
                'last_30_days' => $this->inr($paise($paid()->where('paid_at', '>=', $from30))),
            ],
            'enrollments' => [
                'total' => Enrollment::where('status', 'active')->count(),
                'last_30_days' => Enrollment::where('status', 'active')->where('enrolled_at', '>=', $from30)->count(),
            ],
            'reviews' => [
                'total' => Review::count(),
                'hidden' => Review::where('is_hidden', true)->count(),
            ],
            'revenue_by_day' => $byDay,
            'top_courses' => $top->map(fn ($r) => [
                'course_id' => $r->course_id,
                'title' => $titles[$r->course_id] ?? null,
                'sales' => (int) $r->sales,
                'revenue' => $this->inr((int) $r->paise),
            ])->values(),
        ]]);
    }

    private function inr(int $paise): string
    {
        return number_format($paise / 100, 2, '.', '');
    }
}