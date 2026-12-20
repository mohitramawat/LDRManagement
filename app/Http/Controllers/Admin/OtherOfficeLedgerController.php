<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ToggleOtherOfficeSettledRequest;
use App\Models\Booking;
use App\Models\OtherOffice;
use App\Services\OtherOfficeLedgerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtherOfficeLedgerController extends Controller
{
    public function __construct(
        private readonly OtherOfficeLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OtherOffice::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $query = OtherOffice::query()->orderBy('office_name');
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where('office_name', 'like', "%{$term}%");
        }
        if ($request->filled('is_settled')) {
            $query->where('is_settled', $request->boolean('is_settled'));
        }

        $offices = $query->get(['id', 'office_name', 'is_active', 'is_settled']);
        $ledgers = $offices->map(fn (OtherOffice $office) => $this->ledger->getLedgerSummary(
            $office->id,
            $fromDate,
            $toDate,
        ))->all();

        if ($request->wantsJson()) {
            return response()->json(['other_office_ledgers' => $ledgers]);
        }

        return view('admin.other-office-ledgers.index', [
            'otherOfficeLedgers' => $ledgers,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function show(Request $request, OtherOffice $otherOffice): JsonResponse|View
    {
        $this->authorize('view', $otherOffice);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $ledger = $this->ledger->getLedgerSummary($otherOffice->id, $fromDate, $toDate);

        if ($request->wantsJson()) {
            return response()->json([
                'other_office' => $otherOffice,
                'ledger' => $ledger,
            ]);
        }

        $bookingsQuery = Booking::query()
            ->onlyOtherOffice()
            ->where('other_office_id', $otherOffice->id)
            ->with('route')
            ->latest('travel_date')
            ->latest('id');

        if ($fromDate !== null) {
            $bookingsQuery->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $bookingsQuery->whereDate('travel_date', '<=', $toDate);
        }

        $paymentsQuery = $otherOffice->otherOfficePayments()->latest('payment_date')->latest('id');
        if ($fromDate !== null) {
            $paymentsQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $paymentsQuery->whereDate('payment_date', '<=', $toDate);
        }

        return view('admin.other-office-ledgers.show', [
            'otherOffice' => $otherOffice,
            'officeBookings' => $bookingsQuery->paginate(20)->withQueryString(),
            'officePayments' => $paymentsQuery->get(),
            'ledger' => $ledger,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function toggleSettled(
        ToggleOtherOfficeSettledRequest $request,
        OtherOffice $otherOffice
    ): JsonResponse|RedirectResponse {
        $this->authorize('toggleSettled', $otherOffice);

        $updated = $this->runService(fn () => $this->ledger->toggleSettled(
            $otherOffice->id,
            $request->boolean('is_settled'),
        ));

        return $this->actionResponse($request, [
            'other_office' => $updated,
            'ledger' => $this->ledger->getLedgerSummary($updated->id),
        ], 'Other Office settlement indicator updated.');
    }
}
