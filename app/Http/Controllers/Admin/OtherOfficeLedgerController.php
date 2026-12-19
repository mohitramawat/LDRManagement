<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ToggleOtherOfficeSettledRequest;
use App\Models\OtherOffice;
use App\Services\OtherOfficeLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtherOfficeLedgerController extends Controller
{
    public function __construct(
        private readonly OtherOfficeLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OtherOffice::class);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        $offices = OtherOffice::query()->orderBy('office_name')->get(['id', 'office_name', 'is_active', 'is_settled']);
        $ledgers = $offices->map(fn (OtherOffice $office) => $this->ledger->getLedgerSummary(
            $office->id,
            $fromDate,
            $toDate,
        ))->all();

        return response()->json([
            'other_office_ledgers' => $ledgers,
        ]);
    }

    public function show(Request $request, OtherOffice $otherOffice): JsonResponse
    {
        $this->authorize('view', $otherOffice);

        $fromDate = $request->filled('from_date') ? (string) $request->input('from_date') : null;
        $toDate = $request->filled('to_date') ? (string) $request->input('to_date') : null;

        return response()->json([
            'other_office' => $otherOffice,
            'ledger' => $this->ledger->getLedgerSummary($otherOffice->id, $fromDate, $toDate),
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
