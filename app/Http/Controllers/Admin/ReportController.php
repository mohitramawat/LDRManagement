<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\DailyBusSupply;
use App\Models\OfficeExpense;
use App\Services\DashboardAnalyticsService;
use App\Services\OfficeExpenseService;
use App\Services\OtherOfficeLedgerService;
use App\Services\OwnerLedgerService;
use App\Services\Support\MonetaryCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics,
        private readonly OwnerLedgerService $ownerLedger,
        private readonly OtherOfficeLedgerService $otherOfficeLedger,
        private readonly OfficeExpenseService $officeExpenses,
    ) {}

    public function bookings(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $query = Booking::query()
            ->with(['bus', 'route', 'owner', 'travelAgent', 'otherOffice'])
            ->latest('travel_date')
            ->latest('id');

        if ($fromDate !== null) {
            $query->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $query->whereDate('travel_date', '<=', $toDate);
        }
        if ($request->filled('booking_type')) {
            $query->where('booking_type', (string) $request->input('booking_type'));
        }
        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }

        return response()->json([
            'summary' => $this->analytics->getSummary($fromDate, $toDate),
            'bookings' => $query->get(),
        ]);
    }

    public function collections(Request $request): JsonResponse
    {
        $this->authorize('viewAny', BookingPayment::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $query = BookingPayment::query()
            ->with('booking')
            ->latest('payment_date')
            ->latest('id');

        if ($fromDate !== null) {
            $query->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $query->whereDate('payment_date', '<=', $toDate);
        }

        $summary = $this->analytics->getSummary($fromDate, $toDate);

        return response()->json([
            'office_collection' => $summary['office_collection'],
            'office_cash' => $summary['office_cash'],
            'office_upi' => $summary['office_upi'],
            'office_other_modes' => $summary['office_other_modes'],
            'direct_owner_receipts' => $summary['direct_owner_receipts'],
            'total_customer_received' => $summary['total_customer_received'],
            'payments' => $query->get(),
        ]);
    }

    public function commissions(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $summary = $this->analytics->getSummary($fromDate, $toDate);

        return response()->json([
            'gross_ticket_sales' => $summary['gross_ticket_sales'],
            'ldr_commission_income' => $summary['ldr_commission_income'],
            'agent_commission_total' => $summary['agent_commission_total'],
            'other_office_share_total' => $summary['other_office_share_total'],
        ]);
    }

    public function ownerSettlements(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;

        $owners = \App\Models\BusOwner::query()->orderBy('name')->get(['id']);

        return response()->json([
            'owner_settlements' => $owners->map(
                fn ($owner) => $this->ownerLedger->getOwnerSummary($owner->id, $fromDate, $toDate, $busId)
            )->all(),
        ]);
    }

    public function otherOfficeSettlements(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $offices = \App\Models\OtherOffice::query()->orderBy('office_name')->get(['id']);

        return response()->json([
            'other_office_settlements' => $offices->map(
                fn ($office) => $this->otherOfficeLedger->getLedgerSummary($office->id, $fromDate, $toDate)
            )->all(),
        ]);
    }

    public function supplies(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DailyBusSupply::class);

        $query = DailyBusSupply::query()->with(['bus', 'supplyItem'])->latest('issue_date')->latest('id');

        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', (string) $request->input('to_date'));
        }

        $entries = $query->get();
        $totalDeduction = '0.00';
        foreach ($entries as $entry) {
            $totalDeduction = MonetaryCalculator::add($totalDeduction, $entry->total_amount);
        }

        return response()->json([
            'total_deduction' => $totalDeduction,
            'supplies' => $entries,
        ]);
    }

    public function expensesAndNetIncome(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OfficeExpense::class);

        if ($request->filled('year') && $request->filled('month')) {
            $validated = $request->validate([
                'year' => ['required', 'integer', 'min:2020', 'max:2100'],
                'month' => ['required', 'integer', 'min:1', 'max:12'],
            ]);

            $monthly = $this->officeExpenses->getMonthlySummary((int) $validated['year'], (int) $validated['month']);
            $start = sprintf('%04d-%02d-01', (int) $validated['year'], (int) $validated['month']);
            $end = date('Y-m-t', strtotime($start));
            $analytics = $this->analytics->getSummary($start, $end);

            return response()->json([
                'expense_summary' => $monthly,
                'ldr_commission_income' => $analytics['ldr_commission_income'],
                'office_expenses' => $analytics['office_expenses'],
                'net_office_income' => $analytics['net_office_income'],
            ]);
        }

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $analytics = $this->analytics->getSummary($fromDate, $toDate);

        return response()->json([
            'ldr_commission_income' => $analytics['ldr_commission_income'],
            'office_expenses' => $analytics['office_expenses'],
            'net_office_income' => $analytics['net_office_income'],
        ]);
    }
}
