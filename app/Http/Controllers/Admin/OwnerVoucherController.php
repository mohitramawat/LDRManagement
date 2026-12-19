<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinalizeOwnerVoucherRequest;
use App\Http\Requests\Admin\ReopenOwnerVoucherRequest;
use App\Http\Requests\Admin\StoreOwnerVoucherRequest;
use App\Models\OwnerVoucher;
use App\Services\OwnerVoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OwnerVoucherController extends Controller
{
    public function __construct(
        private readonly OwnerVoucherService $vouchers,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OwnerVoucher::class);

        $query = OwnerVoucher::query()->with(['bus', 'owner'])->latest('period_end_date')->latest('id');

        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', (int) $request->input('owner_id'));
        }
        if ($request->filled('workflow_status')) {
            $query->where('workflow_status', (string) $request->input('workflow_status'));
        }

        return response()->json([
            'owner_vouchers' => $query->paginate(25),
        ]);
    }

    public function preview(StoreOwnerVoucherRequest $request): JsonResponse
    {
        $this->authorize('create', OwnerVoucher::class);

        $validated = $request->validated();

        $preview = $this->runService(fn () => $this->vouchers->preview(
            (int) $validated['bus_id'],
            (string) $validated['period_type'],
            $validated['period_start_date'] ?? null,
            $validated['period_end_date'] ?? null,
        ));

        return response()->json([
            'preview' => $preview,
        ]);
    }

    public function store(StoreOwnerVoucherRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', OwnerVoucher::class);

        $voucher = $this->runService(fn () => $this->vouchers->createDraft(
            $request->validated(),
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'owner_voucher' => $voucher,
        ], 'Owner voucher draft created.', 201);
    }

    public function show(OwnerVoucher $ownerVoucher): JsonResponse
    {
        $this->authorize('view', $ownerVoucher);

        return response()->json([
            'owner_voucher' => $ownerVoucher->load(['bus', 'owner', 'voucherBookings', 'ownerPayments']),
        ]);
    }

    public function finalize(FinalizeOwnerVoucherRequest $request, OwnerVoucher $ownerVoucher): JsonResponse|RedirectResponse
    {
        $this->authorize('finalize', $ownerVoucher);

        $finalized = $this->runService(fn () => $this->vouchers->finalize(
            $ownerVoucher->id,
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'owner_voucher' => $finalized,
        ], 'Owner voucher finalized.');
    }

    public function reopen(ReopenOwnerVoucherRequest $request, OwnerVoucher $ownerVoucher): JsonResponse|RedirectResponse
    {
        $this->authorize('reopen', $ownerVoucher);

        $validated = $request->validated();

        $reopened = $this->runService(fn () => $this->vouchers->reopen(
            $ownerVoucher->id,
            $request->user(),
            $validated['reopen_reason'] ?? null,
        ));

        return $this->actionResponse($request, [
            'owner_voucher' => $reopened,
        ], 'Owner voucher reopened.');
    }

    public function exportPdf(OwnerVoucher $ownerVoucher): JsonResponse
    {
        $this->authorize('exportPdf', $ownerVoucher);

        $dto = $this->vouchers->toPdfDto($ownerVoucher);

        // Strictly expose only OwnerVoucherPdfDto fields (excludes gross_fare_total, ldr_commission_total, agent_commission_total)
        return response()->json([
            'voucher_pdf' => [
                'voucher_number' => $dto->voucherNumber,
                'period_start_date' => $dto->periodStartDate,
                'period_end_date' => $dto->periodEndDate,
                'issue_date' => $dto->issueDate,
                'owner_name' => $dto->ownerName,
                'bus_number' => $dto->busNumber,
                'routes_summary' => $dto->routesSummary,
                'total_trips_count' => $dto->totalTripsCount,
                'total_seats_count' => $dto->totalSeatsCount,
                'net_owner_payable' => $dto->netOwnerPayable,
                'bedsheet_qty' => $dto->bedsheetQty,
                'bedsheet_deduction_total' => $dto->bedsheetDeductionTotal,
                'water_bottle_qty' => $dto->waterBottleQty,
                'water_bottle_deduction_total' => $dto->waterBottleDeductionTotal,
                'final_owner_payable' => $dto->finalOwnerPayable,
                'direct_owner_receipts_total' => $dto->directOwnerReceiptsTotal,
                'earlier_owner_payments_total' => $dto->earlierOwnerPaymentsTotal,
                'remaining_payable' => $dto->remainingPayable,
                'is_negative_payable_flagged' => $dto->isNegativePayableFlagged,
                'workflow_status' => $dto->workflowStatus->value,
                'settlement_status' => $dto->settlementStatus->value,
                'previous_payments' => $dto->previousPayments,
            ],
        ]);
    }
}
