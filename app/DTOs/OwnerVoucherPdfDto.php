<?php

namespace App\DTOs;

use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Models\OwnerVoucher;

/**
 * Confidential external Owner Voucher projection.
 * Strictly omits gross_fare_total, ldr_commission_total, and agent_commission_total.
 */
final readonly class OwnerVoucherPdfDto
{
    /**
     * @param  array<int, array{payment_reference: string, payment_date: string, amount: string, payment_mode: string}>  $previousPayments
     */
    public function __construct(
        public string $voucherNumber,
        public string $periodStartDate,
        public string $periodEndDate,
        public string $issueDate,
        public string $ownerName,
        public string $busNumber,
        public string $routesSummary,
        public int $totalTripsCount,
        public int $totalSeatsCount,
        public string $netOwnerPayable,
        public int $bedsheetQty,
        public string $bedsheetDeductionTotal,
        public int $waterBottleQty,
        public string $waterBottleDeductionTotal,
        public string $finalOwnerPayable,
        public string $directOwnerReceiptsTotal,
        public string $earlierOwnerPaymentsTotal,
        public string $remainingPayable,
        public bool $isNegativePayableFlagged,
        public OwnerVoucherStatus $workflowStatus,
        public OwnerVoucherSettlementStatus $settlementStatus,
        public array $previousPayments,
    ) {}

    public static function fromVoucher(OwnerVoucher $voucher): self
    {
        $voucher->loadMissing(['ownerPayments' => fn ($query) => $query->orderBy('payment_date')->orderBy('id')]);

        $payments = $voucher->ownerPayments->map(fn ($payment) => [
            'payment_reference' => $payment->payment_reference,
            'payment_date' => $payment->payment_date->format('Y-m-d'),
            'amount' => (string) $payment->amount,
            'payment_mode' => $payment->payment_mode->label(),
        ])->all();

        return new self(
            voucherNumber: $voucher->voucher_number,
            periodStartDate: $voucher->period_start_date->format('Y-m-d'),
            periodEndDate: $voucher->period_end_date->format('Y-m-d'),
            issueDate: $voucher->issue_date->format('Y-m-d'),
            ownerName: $voucher->owner_name_snapshot,
            busNumber: $voucher->bus_number_snapshot,
            routesSummary: (string) ($voucher->routes_summary_snapshot ?? ''),
            totalTripsCount: (int) $voucher->total_trips_count,
            totalSeatsCount: (int) $voucher->total_seats_count,
            netOwnerPayable: (string) $voucher->net_owner_payable,
            bedsheetQty: (int) $voucher->bedsheet_qty,
            bedsheetDeductionTotal: (string) $voucher->bedsheet_deduction_total,
            waterBottleQty: (int) $voucher->water_bottle_qty,
            waterBottleDeductionTotal: (string) $voucher->water_bottle_deduction_total,
            finalOwnerPayable: (string) $voucher->final_owner_payable,
            directOwnerReceiptsTotal: (string) $voucher->direct_owner_receipts_total,
            earlierOwnerPaymentsTotal: (string) $voucher->earlier_owner_payments_total,
            remainingPayable: (string) $voucher->remaining_payable,
            isNegativePayableFlagged: (bool) $voucher->is_negative_payable_flagged,
            workflowStatus: $voucher->workflow_status,
            settlementStatus: $voucher->settlement_status,
            previousPayments: $payments,
        );
    }
}
