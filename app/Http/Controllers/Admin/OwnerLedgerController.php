<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Services\OwnerLedgerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerLedgerController extends Controller
{
    public function __construct(
        private readonly OwnerLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OwnerVoucher::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;

        $ownerQuery = BusOwner::query()->orderBy('name');
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $ownerQuery->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $owners = $ownerQuery->get(['id', 'name', 'phone', 'is_active']);
        $ledgers = $owners->map(fn (BusOwner $owner) => $this->ledger->getOwnerSummary(
            $owner->id,
            $fromDate,
            $toDate,
            $busId,
        ))->all();

        if ($request->wantsJson()) {
            return response()->json(['owner_ledgers' => $ledgers]);
        }

        return view('admin.owner-ledgers.index', [
            'ownerLedgers' => $ledgers,
            'buses' => Bus::query()->orderBy('bus_number')->get(['id', 'bus_number']),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'busId' => $busId,
        ]);
    }

    public function show(Request $request, BusOwner $busOwner): JsonResponse|View
    {
        $this->authorize('view', $busOwner);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;

        $ledger = $this->ledger->getOwnerSummary($busOwner->id, $fromDate, $toDate, $busId);

        if ($request->wantsJson()) {
            return response()->json([
                'owner' => $busOwner,
                'ledger' => $ledger,
            ]);
        }

        $busOwner->load(['buses' => fn ($q) => $q->orderBy('bus_number')]);

        $busBreakdown = $busOwner->buses->map(function (Bus $bus) use ($busOwner, $fromDate, $toDate): array {
            return [
                'bus' => $bus,
                'summary' => $this->ledger->getOwnerSummary($busOwner->id, $fromDate, $toDate, $bus->id),
            ];
        })->all();

        $paymentsQuery = OwnerPayment::query()
            ->where('owner_id', $busOwner->id)
            ->with(['bus', 'ownerVoucher'])
            ->latest('payment_date')
            ->latest('id');

        if ($busId !== null) {
            $paymentsQuery->where('bus_id', $busId);
        }
        if ($fromDate !== null) {
            $paymentsQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $paymentsQuery->whereDate('payment_date', '<=', $toDate);
        }

        return view('admin.owner-ledgers.show', [
            'owner' => $busOwner,
            'ledger' => $ledger,
            'busBreakdown' => $busBreakdown,
            'ownerPayments' => $paymentsQuery->limit(25)->get(),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'busId' => $busId,
        ]);
    }
}
