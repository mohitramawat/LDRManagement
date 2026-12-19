<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasRole('Admin'), 403);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        return response()->json([
            'summary' => $this->analytics->getSummary($fromDate, $toDate),
        ]);
    }
}
