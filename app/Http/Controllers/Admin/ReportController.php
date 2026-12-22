<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingType;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\CustomerCredit;
use App\Models\DailyBusSupply;
use App\Models\OfficeExpense;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Models\Route as TravelRoute;
use App\Services\DashboardAnalyticsService;
use App\Services\OfficeExpenseService;
use App\Services\OtherOfficeLedgerService;
use App\Services\OwnerLedgerService;
use App\Services\Support\MonetaryCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics,
        private readonly OwnerLedgerService $ownerLedger,
        private readonly OtherOfficeLedgerService $otherOfficeLedger,
        private readonly OfficeExpenseService $officeExpenses,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        $tab = (string) $request->input('tab', 'income');
        if (! in_array($tab, ['income', 'bookings', 'owners', 'others', 'supplies', 'expenses'], true)) {
            $tab = 'income';
        }

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;
        $routeId = $request->filled('route_id') ? (int) $request->input('route_id') : null;
        $bookingType = $request->filled('booking_type') ? (string) $request->input('booking_type') : null;
        $rawChannel = (string) $request->input('channel', '');
        $channel = in_array($rawChannel, ['offline', 'online'], true) ? $rawChannel : '';
        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $summary = $this->analytics->getSummary($fromDate, $toDate);
        $expenseMonthly = $this->officeExpenses->getMonthlySummary($year, $month);
        $tab1Metrics = $this->buildPeriodChannelAndFlowMetrics($fromDate, $toDate);

        // Side-by-side Offline vs Online period totals (independent of table pagination)
        $channelBaseQuery = Booking::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('travel_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('travel_date', '<=', $toDate))
            ->when($busId !== null, fn ($q) => $q->where('bus_id', $busId))
            ->when($routeId !== null, fn ($q) => $q->where('route_id', $routeId))
            ->get([
                'booking_type',
                'number_of_seats',
                'total_fare',
                'ldr_commission_amount',
                'agent_commission_amount',
                'platform_commission_amount',
                'other_office_share_amount',
                'owner_payable_before_supplies',
            ]);

        $summarizeBucket = static function (iterable $rows): array {
            $count = 0;
            $seats = 0;
            $gross = '0.00';
            $ldr = '0.00';
            $agent = '0.00';
            $platform = '0.00';
            $other = '0.00';
            $ownerPay = '0.00';
            foreach ($rows as $row) {
                $count++;
                $seats += (int) $row->number_of_seats;
                $gross = MonetaryCalculator::add($gross, (string) $row->total_fare);
                $ldr = MonetaryCalculator::add($ldr, (string) $row->ldr_commission_amount);
                $agent = MonetaryCalculator::add($agent, (string) $row->agent_commission_amount);
                $platform = MonetaryCalculator::add($platform, (string) $row->platform_commission_amount);
                $other = MonetaryCalculator::add($other, (string) $row->other_office_share_amount);
                $ownerPay = MonetaryCalculator::add($ownerPay, (string) $row->owner_payable_before_supplies);
            }

            return [
                'count' => $count,
                'seats' => $seats,
                'gross_fare' => $gross,
                'ldr_commission' => $ldr,
                'agent_commission' => $agent,
                'platform_commission' => $platform,
                'other_office_share' => $other,
                'owner_payable' => $ownerPay,
            ];
        };

        $offlineVsOnline = [
            'offline' => $summarizeBucket($channelBaseQuery->filter(fn ($b) => $b->booking_type !== BookingType::OnlinePlatform)),
            'online' => $summarizeBucket($channelBaseQuery->filter(fn ($b) => $b->booking_type === BookingType::OnlinePlatform)),
        ];

        // Tab 1: Payment Breakdown, Reversals & Credits (always shows all collections)
        $paymentsQuery = BookingPayment::query()->with('booking')->latest('payment_date')->latest('id');
        if ($fromDate !== null) {
            $paymentsQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $paymentsQuery->whereDate('payment_date', '<=', $toDate);
        }
        $paymentHistory = (clone $paymentsQuery)->limit(30)->get();
        $reversalHistory = (clone $paymentsQuery)
            ->where('entry_type', '!=', 'payment')
            ->limit(30)
            ->get();
        $customerCredits = CustomerCredit::query()
            ->with('sourceBooking')
            ->latest('credit_date')
            ->latest('id')
            ->limit(30)
            ->get();
        $outstandingBookings = Booking::query()
            ->with('payments')
            ->when($fromDate !== null, fn ($q) => $q->whereDate('travel_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('travel_date', '<=', $toDate))
            ->latest('travel_date')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (Booking $b): ?array {
                $paid = '0.00';
                foreach ($b->payments as $p) {
                    $paid = MonetaryCalculator::add($paid, $p->amount);
                }
                $due = MonetaryCalculator::maxZero(MonetaryCalculator::sub($b->total_fare, $paid));
                if (MonetaryCalculator::cmp($due, '0.00') <= 0) {
                    return null;
                }

                return [
                    'booking' => $b,
                    'paid' => $paid,
                    'due' => $due,
                ];
            })
            ->filter()
            ->values()
            ->all();

        // Tab 2: Detailed Booking Reports (Date/Bus/Route/Type/Passenger & Seats)
        $bookingsQuery = Booking::query()
            ->with(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'payments'])
            ->latest('travel_date')
            ->latest('id');
        if ($fromDate !== null) {
            $bookingsQuery->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $bookingsQuery->whereDate('travel_date', '<=', $toDate);
        }
        if ($busId !== null) {
            $bookingsQuery->where('bus_id', $busId);
        }
        if ($routeId !== null) {
            $bookingsQuery->where('route_id', $routeId);
        }
        if ($channel === 'online') {
            $bookingsQuery->where('booking_type', BookingType::OnlinePlatform->value);
        } elseif ($channel === 'offline') {
            $bookingsQuery->where('booking_type', '!=', BookingType::OnlinePlatform->value);
        }
        if ($bookingType !== null) {
            $bookingsQuery->where('booking_type', $bookingType);
        }
        if ($search !== null && $search !== '') {
            $bookingsQuery->where(function ($q) use ($search): void {
                $q->where('booking_reference', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_mobile', 'like', "%{$search}%");
            });
        }

        $bookingsReport = (clone $bookingsQuery)->paginate(20)->withQueryString();
        $allFilteredBookings = (clone $bookingsQuery)->get([
            'booking_type',
            'bus_number_snapshot',
            'route_name_snapshot',
            'number_of_seats',
            'seat_numbers_summary',
            'total_fare',
            'ldr_commission_amount',
            'agent_commission_amount',
            'platform_commission_amount',
            'other_office_share_amount',
            'owner_payable_before_supplies',
        ]);
        $filteredReportSummary = $summarizeBucket($allFilteredBookings);

        $bookingTypeBreakdown = $this->groupBookingSummary($allFilteredBookings, fn ($b) => $b->booking_type->label());
        $busBookingBreakdown = $this->groupBookingSummary($allFilteredBookings, fn ($b) => $b->bus_number_snapshot ?: 'Other Office (No Bus)');
        $routeBookingBreakdown = $this->groupBookingSummary($allFilteredBookings, fn ($b) => $b->route_name_snapshot ?: '—');

        // Tab 3: Owner Financial Reports
        $ownerSettlements = BusOwner::query()->orderBy('name')->get(['id'])->map(
            fn ($owner) => $this->ownerLedger->getOwnerSummary($owner->id, $fromDate, $toDate, $busId)
        )->all();

        $busOwnerLedgers = Bus::query()
            ->with('owner')
            ->orderBy('bus_number')
            ->get()
            ->map(function (Bus $bus) use ($fromDate, $toDate): array {
                return [
                    'bus_number' => $bus->bus_number,
                    'owner_name' => $bus->owner?->name ?? 'N/A',
                    'summary' => $this->ownerLedger->getOwnerSummary($bus->owner_id, $fromDate, $toDate, $bus->id),
                ];
            })->all();

        $ownerVoucherHistory = OwnerVoucher::query()
            ->with(['bus', 'owner'])
            ->latest('period_end_date')
            ->latest('id')
            ->limit(25)
            ->get();

        $ownerPaymentHistory = OwnerPayment::query()
            ->with(['owner', 'bus', 'ownerVoucher'])
            ->latest('payment_date')
            ->latest('id')
            ->limit(25)
            ->get();

        // Tab 4: Other Office Combined + Mandatory Individual Commission Report
        $otherOffices = OtherOffice::query()->orderBy('office_name')->get();
        $otherOfficeSettlements = $otherOffices->map(
            fn ($office) => $this->otherOfficeLedger->getLedgerSummary($office->id, $fromDate, $toDate)
        )->all();

        $selectedOfficeId = $request->filled('other_office_id')
            ? (int) $request->input('other_office_id')
            : $otherOffices->first()?->id;
        $selectedOtherOffice = $selectedOfficeId ? $otherOffices->firstWhere('id', $selectedOfficeId) : null;
        [$ooPeriod, $ooFromDate, $ooToDate, $ooPeriodLabel] = $this->resolveOtherOfficePeriod($request);
        $individualOfficeReport = $selectedOtherOffice
            ? $this->buildOtherOfficeIndividualReport($selectedOtherOffice, $ooFromDate, $ooToDate)
            : null;

        // Tab 5: Daily Bus Supplies
        $suppliesQuery = DailyBusSupply::query()->with(['bus', 'supplyItem'])->latest('issue_date')->latest('id');
        if ($busId !== null) {
            $suppliesQuery->where('bus_id', $busId);
        }
        if ($fromDate !== null) {
            $suppliesQuery->whereDate('issue_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $suppliesQuery->whereDate('issue_date', '<=', $toDate);
        }
        $supplies = $suppliesQuery->limit(50)->get();
        $suppliesTotal = '0.00';
        foreach ($supplies as $entry) {
            $suppliesTotal = MonetaryCalculator::add($suppliesTotal, $entry->total_amount);
        }

        // Tab 6: Date-wise Expenses & Net Income for selected year/month or date range
        $expenseStart = $fromDate ?? sprintf('%04d-%02d-01', $year, $month);
        $expenseEnd = $toDate ?? date('Y-m-t', strtotime($expenseStart));
        $netIncomePeriod = $this->analytics->getSummary($expenseStart, $expenseEnd);
        $expenseRows = OfficeExpense::query()
            ->with('category')
            ->whereDate('expense_date', '>=', $expenseStart)
            ->whereDate('expense_date', '<=', $expenseEnd)
            ->latest('expense_date')
            ->latest('id')
            ->limit(50)
            ->get();

        return view('admin.reports.index', [
            'tab' => $tab,
            'summary' => $summary,
            'tab1Metrics' => $tab1Metrics,
            'paymentHistory' => $paymentHistory,
            'reversalHistory' => $reversalHistory,
            'customerCredits' => $customerCredits,
            'outstandingBookings' => $outstandingBookings,
            'bookingsReport' => $bookingsReport,
            'bookingTypeBreakdown' => $bookingTypeBreakdown,
            'busBookingBreakdown' => $busBookingBreakdown,
            'routeBookingBreakdown' => $routeBookingBreakdown,
            'expenseMonthly' => $expenseMonthly,
            'expenseRows' => $expenseRows,
            'netIncomePeriod' => $netIncomePeriod,
            'expenseStart' => $expenseStart,
            'expenseEnd' => $expenseEnd,
            'ownerSettlements' => $ownerSettlements,
            'busOwnerLedgers' => $busOwnerLedgers,
            'ownerVoucherHistory' => $ownerVoucherHistory,
            'ownerPaymentHistory' => $ownerPaymentHistory,
            'otherOffices' => $otherOffices,
            'otherOfficeSettlements' => $otherOfficeSettlements,
            'selectedOtherOffice' => $selectedOtherOffice,
            'ooPeriod' => $ooPeriod,
            'ooFromDate' => $ooFromDate,
            'ooToDate' => $ooToDate,
            'ooPeriodLabel' => $ooPeriodLabel,
            'individualOfficeReport' => $individualOfficeReport,
            'supplies' => $supplies,
            'suppliesTotal' => $suppliesTotal,
            'buses' => Bus::query()->orderBy('bus_number')->get(['id', 'bus_number']),
            'routes' => TravelRoute::query()->orderBy('route_name')->get(['id', 'route_name']),
            'bookingTypes' => BookingType::cases(),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'busId' => $busId,
            'routeId' => $routeId,
            'bookingType' => $bookingType,
            'channel' => $channel,
            'offlineVsOnline' => $offlineVsOnline,
            'filteredReportSummary' => $filteredReportSummary,
            'search' => $search,
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function exportOtherOfficePdf(Request $request): Response
    {
        $this->authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'other_office_id' => ['required', 'integer', 'exists:other_offices,id'],
            'oo_period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'custom'])],
            'oo_from_date' => ['nullable', 'date'],
            'oo_to_date' => ['nullable', 'date', 'after_or_equal:oo_from_date'],
        ]);

        $office = OtherOffice::findOrFail((int) $validated['other_office_id']);
        $this->authorize('view', $office);

        [, $fromDate, $toDate, $periodLabel] = $this->resolveOtherOfficePeriod($request);
        $report = $this->buildOtherOfficeIndividualReport($office, $fromDate, $toDate);
        $slug = Str::slug($office->office_name) ?: 'other-office';

        return Pdf::loadView('admin.pdf.other-office-report', [
            'office' => $office,
            'periodLabel' => $periodLabel,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'report' => $report,
        ])->setPaper('a4', 'portrait')->download("other-office-report-{$slug}.pdf");
    }

    public function exportMonthlyOfficePdf(Request $request): Response
    {
        $this->authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $monthLabel = date('F Y', strtotime($startDate));
        $periodLabel = date('d M Y', strtotime($startDate)).' – '.date('d M Y', strtotime($endDate));

        $summary = $this->analytics->getSummary($startDate, $endDate);
        $expenseMonthly = $this->officeExpenses->getMonthlySummary($year, $month);
        $metrics = $this->buildPeriodChannelAndFlowMetrics($startDate, $endDate);

        $monthBookings = Booking::query()
            ->with(['bus.currentRoute', 'otherOffice'])
            ->whereDate('travel_date', '>=', $startDate)
            ->whereDate('travel_date', '<=', $endDate)
            ->orderBy('travel_date')
            ->orderBy('id')
            ->get();

        $busGroups = [];
        foreach ($monthBookings as $b) {
            if ($b->booking_type === BookingType::OtherOffice || ! $b->bus_number_snapshot) {
                $officeName = trim((string) ($b->other_office_name_snapshot ?: $b->otherOffice?->office_name ?: 'Other Office'));
                $groupKey = 'office:'.mb_strtolower($officeName);
                $label = $officeName;
                $assignedRoute = null;
                $isOtherOffice = true;
            } else {
                $groupKey = 'bus:'.$b->bus_id;
                $label = $b->bus_number_snapshot;
                $assignedRoute = $b->bus?->currentRoute?->route_name;
                $isOtherOffice = false;
            }

            if (! isset($busGroups[$groupKey])) {
                $busGroups[$groupKey] = [
                    'label' => $label,
                    'assigned_route' => $assignedRoute,
                    'is_other_office' => $isOtherOffice,
                    'count' => 0,
                    'seats' => 0,
                    'gross_fare' => '0.00',
                    'ldr_commission' => '0.00',
                    'agent_commission' => '0.00',
                    'platform_commission' => '0.00',
                    'other_office_share' => '0.00',
                ];
            }

            $busGroups[$groupKey]['count']++;
            $busGroups[$groupKey]['seats'] += (int) $b->number_of_seats;
            $busGroups[$groupKey]['gross_fare'] = MonetaryCalculator::add($busGroups[$groupKey]['gross_fare'], $b->total_fare);
            $busGroups[$groupKey]['ldr_commission'] = MonetaryCalculator::add($busGroups[$groupKey]['ldr_commission'], $b->ldr_commission_amount);
            $busGroups[$groupKey]['agent_commission'] = MonetaryCalculator::add($busGroups[$groupKey]['agent_commission'], $b->agent_commission_amount);
            $busGroups[$groupKey]['platform_commission'] = MonetaryCalculator::add($busGroups[$groupKey]['platform_commission'], $b->platform_commission_amount ?? '0.00');
            $busGroups[$groupKey]['other_office_share'] = MonetaryCalculator::add($busGroups[$groupKey]['other_office_share'], $b->other_office_share_amount);
        }
        // SLDR buses first, Other Booking Offices right after
        $busBreakdown = array_values($busGroups);
        usort($busBreakdown, fn ($a, $b) => ($a['is_other_office'] <=> $b['is_other_office']) ?: strcmp($a['label'], $b['label']));

        $expenseRows = OfficeExpense::query()
            ->with('category')
            ->whereDate('expense_date', '>=', $startDate)
            ->whereDate('expense_date', '<=', $endDate)
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $expenseByCategory = [];
        foreach ($expenseRows as $exp) {
            $catName = $exp->category?->name ?? 'Uncategorized';
            if (! isset($expenseByCategory[$catName])) {
                $expenseByCategory[$catName] = [
                    'name' => $catName,
                    'count' => 0,
                    'amount' => '0.00',
                ];
            }
            $expenseByCategory[$catName]['count']++;
            $expenseByCategory[$catName]['amount'] = MonetaryCalculator::add($expenseByCategory[$catName]['amount'], $exp->amount);
        }
        uasort($expenseByCategory, fn ($a, $b) => (float) $b['amount'] <=> (float) $a['amount']);

        $ownerPayoutRows = OwnerPayment::query()
            ->whereDate('payment_date', '>=', $startDate)
            ->whereDate('payment_date', '<=', $endDate)
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $otherOfficePayoutRows = OtherOfficePayment::query()
            ->with('otherOffice')
            ->whereDate('payment_date', '>=', $startDate)
            ->whereDate('payment_date', '<=', $endDate)
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $monthPadded = str_pad((string) $month, 2, '0', STR_PAD_LEFT);

        return Pdf::loadView('admin.pdf.monthly-office-report', [
            'year' => $year,
            'month' => $month,
            'monthLabel' => $monthLabel,
            'periodLabel' => $periodLabel,
            'summary' => $summary,
            'expenseMonthly' => $expenseMonthly,
            'metrics' => $metrics,
            'busBreakdown' => $busBreakdown,
            'expenseByCategory' => array_values($expenseByCategory),
            'expenseRows' => $expenseRows,
            'ownerPayoutRows' => $ownerPayoutRows,
            'otherOfficePayoutRows' => $otherOfficePayoutRows,
        ])->setPaper('a4', 'portrait')->download("monthly-office-report-{$year}-{$monthPadded}.pdf");
    }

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
        if ($request->filled('route_id')) {
            $query->where('route_id', (int) $request->input('route_id'));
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
        if ($request->filled('collection_channel')) {
            $query->where('collection_channel', (string) $request->input('collection_channel'));
        }
        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', (string) $request->input('payment_mode'));
        }
        if ($request->filled('entry_type')) {
            $query->where('entry_type', (string) $request->input('entry_type'));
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

        $owners = BusOwner::query()->orderBy('name')->get(['id']);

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

        $offices = OtherOffice::query()->orderBy('office_name')->get(['id']);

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

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function resolveOtherOfficePeriod(Request $request): array
    {
        $period = (string) $request->input('oo_period', 'monthly');
        $today = now()->format('Y-m-d');

        if ($period === 'daily') {
            return ['daily', $today, $today, 'Daily (' . date('d M Y', strtotime($today)) . ')'];
        }
        if ($period === 'weekly') {
            $start = now()->subDays(6)->format('Y-m-d');

            return ['weekly', $start, $today, 'Weekly (' . date('d M', strtotime($start)) . ' – ' . date('d M Y', strtotime($today)) . ')'];
        }
        if ($period === 'custom') {
            $start = $request->filled('oo_from_date') ? (string) $request->input('oo_from_date') : now()->startOfMonth()->format('Y-m-d');
            $end = $request->filled('oo_to_date') ? (string) $request->input('oo_to_date') : $today;
            if ($end < $start) {
                $end = $start;
            }

            return ['custom', $start, $end, 'Custom (' . date('d M Y', strtotime($start)) . ' – ' . date('d M Y', strtotime($end)) . ')'];
        }

        $start = now()->startOfMonth()->format('Y-m-d');
        $end = now()->endOfMonth()->format('Y-m-d');

        return ['monthly', $start, $end, 'Monthly (' . now()->format('F Y') . ')'];
    }

    /**
     * Strictly uses OtherOfficeLedgerService for monetary figures (no duplicated commission math).
     *
     * @return array<string, mixed>
     */
    private function buildOtherOfficeIndividualReport(OtherOffice $office, string $fromDate, string $toDate): array
    {
        $ledger = $this->otherOfficeLedger->getLedgerSummary($office->id, $fromDate, $toDate);

        $bookings = Booking::query()
            ->onlyOtherOffice()
            ->where('other_office_id', $office->id)
            ->with('route')
            ->whereDate('travel_date', '>=', $fromDate)
            ->whereDate('travel_date', '<=', $toDate)
            ->latest('travel_date')
            ->latest('id')
            ->get();

        $totalFare = '0.00';
        $ldrCommissionTotal = '0.00';
        foreach ($bookings as $booking) {
            $totalFare = MonetaryCalculator::add($totalFare, $booking->total_fare);
            $ldrCommissionTotal = MonetaryCalculator::add($ldrCommissionTotal, $booking->ldr_commission_amount);
        }

        $payments = OtherOfficePayment::query()
            ->where('other_office_id', $office->id)
            ->whereDate('payment_date', '>=', $fromDate)
            ->whereDate('payment_date', '<=', $toDate)
            ->latest('payment_date')
            ->latest('id')
            ->get();

        return [
            'office' => $office,
            'ledger' => $ledger,
            'total_tickets' => $bookings->count(),
            'total_fare' => $totalFare,
            'ldr_commission_total' => $ldrCommissionTotal,
            'bookings' => $bookings,
            'payments' => $payments,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function groupBookingSummary($bookings, callable $keyResolver): array
    {
        $groups = [];
        foreach ($bookings as $b) {
            $key = (string) $keyResolver($b);
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'label' => $key,
                    'count' => 0,
                    'seats' => 0,
                    'sleepers' => 0,
                    'sitting' => 0,
                    'gross_fare' => '0.00',
                    'ldr_commission' => '0.00',
                    'agent_commission' => '0.00',
                    'platform_commission' => '0.00',
                    'other_office_share' => '0.00',
                ];
            }

            $seats = (int) $b->number_of_seats;
            $seatType = \App\DTOs\OwnerVoucherPdfDto::classifyVoucherSeatType($seats, (string) ($b->seat_numbers_summary ?? ''));
            $groups[$key]['count']++;
            $groups[$key]['seats'] += $seats;
            if ($seatType === 'sitting') {
                $groups[$key]['sitting'] += $seats;
            } else {
                $groups[$key]['sleepers'] += $seats;
            }
            $groups[$key]['gross_fare'] = MonetaryCalculator::add($groups[$key]['gross_fare'], $b->total_fare);
            $groups[$key]['ldr_commission'] = MonetaryCalculator::add($groups[$key]['ldr_commission'], $b->ldr_commission_amount);
            $groups[$key]['agent_commission'] = MonetaryCalculator::add($groups[$key]['agent_commission'], $b->agent_commission_amount);
            $groups[$key]['platform_commission'] = MonetaryCalculator::add($groups[$key]['platform_commission'], $b->platform_commission_amount ?? '0.00');
            $groups[$key]['other_office_share'] = MonetaryCalculator::add($groups[$key]['other_office_share'], $b->other_office_share_amount);
        }

        foreach ($groups as &$g) {
            $g['seat_label'] = \App\DTOs\OwnerVoucherPdfDto::formatSleeperSittingSummary($g['sleepers'], $g['seats'], $g['sitting']);
        }
        unset($g);

        return array_values($groups);
    }

    /**
     * Build live channel earnings, collection mode breakdown, supplies & payout outflow totals.
     *
     * @return array<string, mixed>
     */
    private function buildPeriodChannelAndFlowMetrics(?string $fromDate, ?string $toDate): array
    {
        $bookings = Booking::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('travel_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('travel_date', '<=', $toDate))
            ->get([
                'booking_type',
                'number_of_seats',
                'total_fare',
                'ldr_commission_amount',
                'agent_commission_amount',
                'platform_commission_amount',
                'other_office_share_amount',
                'owner_payable_before_supplies',
            ]);

        $channels = [];
        foreach (BookingType::cases() as $type) {
            $channels[$type->value] = [
                'key' => $type->value,
                'label' => $type->label(),
                'bookings' => 0,
                'seats' => 0,
                'gross_fare' => '0.00',
                'ldr_commission' => '0.00',
                'third_party_cut' => '0.00',
                'owner_share' => '0.00',
            ];
        }

        foreach ($bookings as $b) {
            $k = $b->booking_type->value;
            $channels[$k]['bookings']++;
            $channels[$k]['seats'] += (int) $b->number_of_seats;
            $channels[$k]['gross_fare'] = MonetaryCalculator::add($channels[$k]['gross_fare'], $b->total_fare);
            $channels[$k]['ldr_commission'] = MonetaryCalculator::add($channels[$k]['ldr_commission'], $b->ldr_commission_amount);
            $cut = MonetaryCalculator::add(
                MonetaryCalculator::add($b->agent_commission_amount, $b->platform_commission_amount),
                $b->other_office_share_amount
            );
            $channels[$k]['third_party_cut'] = MonetaryCalculator::add($channels[$k]['third_party_cut'], $cut);
            $channels[$k]['owner_share'] = MonetaryCalculator::add($channels[$k]['owner_share'], $b->owner_payable_before_supplies);
        }

        $payments = BookingPayment::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('payment_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('payment_date', '<=', $toDate))
            ->get(['collection_channel', 'payment_mode', 'amount']);

        $modes = [
            'cash' => ['label' => 'Office Cash', 'amount' => '0.00'],
            'upi' => ['label' => 'Office UPI', 'amount' => '0.00'],
            'bank_transfer' => ['label' => 'Office Bank / Online', 'amount' => '0.00'],
            'card' => ['label' => 'Office Card', 'amount' => '0.00'],
            'other' => ['label' => 'Office Other', 'amount' => '0.00'],
        ];
        $directTotal = '0.00';

        foreach ($payments as $p) {
            if ($p->collection_channel->value === 'direct_owner_driver') {
                $directTotal = MonetaryCalculator::add($directTotal, $p->amount);

                continue;
            }
            $modeKey = $p->payment_mode->value;
            if (! isset($modes[$modeKey])) {
                $modeKey = 'other';
            }
            $modes[$modeKey]['amount'] = MonetaryCalculator::add($modes[$modeKey]['amount'], $p->amount);
        }

        $suppliesTotal = '0.00';
        foreach (DailyBusSupply::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('issue_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('issue_date', '<=', $toDate))
            ->pluck('total_amount') as $amt) {
            $suppliesTotal = MonetaryCalculator::add($suppliesTotal, $amt);
        }

        $ownerPaidTotal = '0.00';
        foreach (OwnerPayment::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('payment_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('payment_date', '<=', $toDate))
            ->pluck('amount') as $amt) {
            $ownerPaidTotal = MonetaryCalculator::add($ownerPaidTotal, $amt);
        }

        $otherOfficePaidTotal = '0.00';
        foreach (OtherOfficePayment::query()
            ->when($fromDate !== null, fn ($q) => $q->whereDate('payment_date', '>=', $fromDate))
            ->when($toDate !== null, fn ($q) => $q->whereDate('payment_date', '<=', $toDate))
            ->pluck('amount') as $amt) {
            $otherOfficePaidTotal = MonetaryCalculator::add($otherOfficePaidTotal, $amt);
        }

        return [
            'channels' => array_values($channels),
            'modes' => array_values($modes),
            'direct_owner_receipts' => $directTotal,
            'supplies_total' => $suppliesTotal,
            'owner_paid_total' => $ownerPaidTotal,
            'other_office_paid_total' => $otherOfficePaidTotal,
        ];
    }
}
