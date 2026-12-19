<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusOwner;
use App\Models\OwnerVoucher;
use App\Services\OwnerLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerLedgerController extends Controller
{
    public function __construct(
        private readonly OwnerLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OwnerVoucher::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;

        $owners = BusOwner::query()->orderBy('name')->get(['id', 'name', 'phone', 'is_active']);
        $ledgers = $owners->map(fn (BusOwner $owner) => $this->ledger->getOwnerSummary(
            $owner->id,
            $fromDate,
            $toDate,
            $busId,
        ))->all();

        return response()->json([
            'owner_ledgers' => $ledgers,
        ]);
    }

    public function show(Request $request, BusOwner $busOwner): JsonResponse
    {
        $this->authorize('view', $busOwner);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;
        $busId = $request->filled('bus_id') ? (int) $request->input('bus_id') : null;

        return response()->json([
            'owner' => $busOwner,
            'ledger' => $this->ledger->getOwnerSummary($busOwner->id, $fromDate, $toDate, $busId),
        ]);
    }
}
