<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Enums\UpiProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteOwnerVoucherRequest;
use App\Http\Requests\Admin\FinalizeOwnerVoucherRequest;
use App\Http\Requests\Admin\ReopenOwnerVoucherRequest;
use App\Http\Requests\Admin\StoreOwnerVoucherRequest;
use App\Models\Bus;
use App\Models\OwnerVoucher;
use App\Services\OwnerVoucherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OwnerVoucherController extends Controller
{
    public function __construct(
        private readonly OwnerVoucherService $vouchers,
    ) {}

    public function index(Request $request): JsonResponse|View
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
        if ($request->filled('settlement_status')) {
            $query->where('settlement_status', (string) $request->input('settlement_status'));
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('voucher_number', 'like', "%{$term}%")
                    ->orWhere('bus_number_snapshot', 'like', "%{$term}%")
                    ->orWhere('owner_name_snapshot', 'like', "%{$term}%");
            });
        }

        $vouchers = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['owner_vouchers' => $vouchers]);
        }

        return view('admin.owner-vouchers.index', [
            'ownerVouchers' => $vouchers,
            'buses' => Bus::query()->with('owner')->where('is_active', true)->orderBy('bus_number')->get(),
            'periods' => OwnerVoucherPeriod::cases(),
            'statuses' => OwnerVoucherStatus::cases(),
            'settlementStatuses' => OwnerVoucherSettlementStatus::cases(),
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
        ], 'Owner voucher draft created.', 201, route('admin.owner-vouchers.show', $voucher));
    }

    public function show(Request $request, OwnerVoucher $ownerVoucher): JsonResponse|View
    {
        $this->authorize('view', $ownerVoucher);

        $ownerVoucher->load([
            'bus',
            'owner',
            'voucherBookings.booking.route',
            'ownerPayments' => fn ($q) => $q->orderByDesc('payment_date')->orderByDesc('id'),
        ]);

        if ($request->wantsJson()) {
            return response()->json(['owner_voucher' => $ownerVoucher]);
        }

        return view('admin.owner-vouchers.show', [
            'voucher' => $ownerVoucher,
            'applicablePayments' => $this->vouchers->getApplicablePayments($ownerVoucher),
            'pdfPreviewDto' => $this->vouchers->toPdfDto($ownerVoucher),
            'paymentModes' => BookingPaymentMode::cases(),
            'upiProviders' => UpiProvider::cases(),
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

    public function destroy(DeleteOwnerVoucherRequest $request, OwnerVoucher $ownerVoucher): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $ownerVoucher);

        $deleted = $this->runService(fn () => $this->vouchers->deleteFinalized(
            $ownerVoucher->id,
            $request->user(),
        ));

        $message = "Voucher {$deleted['voucher_number']} deleted. Bookings, supplies, and payments were preserved.";
        if ($deleted['unlinked_payments_count'] > 0) {
            $message .= " ({$deleted['unlinked_payments_count']} payment(s) unlinked for reuse/recreation.)";
        }

        return $this->actionResponse($request, [
            'deleted_voucher' => $deleted,
        ], $message, 200, route('admin.owner-vouchers.index'));
    }

    public function exportPdf(Request $request, OwnerVoucher $ownerVoucher): JsonResponse|Response
    {
        $this->authorize('exportPdf', $ownerVoucher);

        $dto = $this->vouchers->toPdfDto($ownerVoucher);

        if ($request->wantsJson()) {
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
                    'offline_seats_count' => $dto->offlineSeatsCount,
                    'online_seats_count' => $dto->onlineSeatsCount,
                    'offline_owner_payable_total' => $dto->offlineOwnerPayableTotal,
                    'online_owner_payable_total' => $dto->onlineOwnerPayableTotal,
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
                    'route_breakdown' => $dto->routeBreakdown,
                    'daily_route_entries' => $dto->dailyRouteEntries,
                ],
            ]);
        }

        return Pdf::loadView('admin.pdf.owner-voucher', ['dto' => $dto])
            ->setPaper('a4', 'portrait')
            ->download("owner-voucher-{$dto->voucherNumber}.pdf");
    }
}
