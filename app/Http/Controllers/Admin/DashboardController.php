<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingType;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Services\DashboardAnalyticsService;
use App\Services\Support\MonetaryCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        abort_unless($request->user()?->hasRole('Admin'), 403);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $summary = $this->analytics->getSummary($fromDate, $toDate);

        if ($request->wantsJson()) {
            return response()->json([
                'summary' => $summary,
            ]);
        }

        $range = $request->input('range', '7d') === '30d' ? '30d' : '7d';
        $daysCount = $range === '30d' ? 30 : 7;
        $windowStart = Carbon::today()->subDays($daysCount - 1);
        $windowEnd = Carbon::today();

        $trendBookings = Booking::query()
            ->whereDate('travel_date', '>=', $windowStart->format('Y-m-d'))
            ->whereDate('travel_date', '<=', $windowEnd->format('Y-m-d'))
            ->get(['travel_date', 'total_fare']);

        $byDay = [];
        for ($i = 0; $i < $daysCount; $i++) {
            $d = $windowStart->copy()->addDays($i);
            $key = $d->format('Y-m-d');
            $byDay[$key] = [
                'label' => $daysCount === 7 ? $d->format('D') : $d->format('d M'),
                'date' => $key,
                'count' => 0,
                'fare' => '0.00',
            ];
        }

        foreach ($trendBookings as $b) {
            $key = $b->travel_date->format('Y-m-d');
            if (isset($byDay[$key])) {
                $byDay[$key]['count']++;
                $byDay[$key]['fare'] = MonetaryCalculator::add($byDay[$key]['fare'], $b->total_fare);
            }
        }

        $typeCounts = [];
        foreach (BookingType::cases() as $type) {
            $typeCounts[$type->value] = Booking::where('booking_type', $type->value)->count();
        }

        $recentBookings = Booking::query()
            ->with(['bus', 'route', 'payments'])
            ->latest('id')
            ->take(6)
            ->get();

        $recentPayments = BookingPayment::query()
            ->with('booking')
            ->latest('id')
            ->take(6)
            ->get();

        $activeBusesCount = Bus::where('is_active', true)->count();
        $totalBusesCount = Bus::count();

        return view('admin.dashboard', [
            'summary' => $summary,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'range' => $range,
            'trendSeries' => array_values($byDay),
            'typeCounts' => $typeCounts,
            'recentBookings' => $recentBookings,
            'recentPayments' => $recentPayments,
            'activeBusesCount' => $activeBusesCount,
            'totalBusesCount' => $totalBusesCount,
        ]);
    }
}
