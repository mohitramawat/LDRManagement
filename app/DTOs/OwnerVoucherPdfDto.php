<?php

namespace App\DTOs;

use App\Enums\BookingType;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Services\Support\MonetaryCalculator;

/**
 * Confidential external Owner Voucher projection.
 * Strictly omits gross_fare_total, ldr_commission_total, agent_commission_total, and platform_commission_total.
 */
final readonly class OwnerVoucherPdfDto
{
    /**
     * @param  array<int, array{payment_reference: string, payment_date: string, amount: string, payment_mode: string, collected_by_name: ?string, is_advance: bool}>  $previousPayments
     * @param  array<int, array{route_name: string, offline_bookings: int, online_bookings: int, offline_seats: int, online_seats: int, total_seats: int, offline_payable: string, online_payable: string, total_payable: string}>  $routeBreakdown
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
        public int $sleeperSeatsCount = 0,
        public ?string $ownerPhone = null,
        public ?string $assignedRoute = null,
        public string $offlineOwnerPayableTotal = '0.00',
        public string $onlineOwnerPayableTotal = '0.00',
        public int $offlineSeatsCount = 0,
        public int $onlineSeatsCount = 0,
        public int $offlineSleeperSeatsCount = 0,
        public int $onlineSleeperSeatsCount = 0,
        public array $routeBreakdown = [],
    ) {}

    public static function fromVoucher(OwnerVoucher $voucher): self
    {
        if ($voucher->workflow_status === OwnerVoucherStatus::Finalized) {
            $paymentRows = $voucher->ownerPayments()->orderBy('payment_date')->orderBy('id')->get();
        } else {
            $end = $voucher->period_end_date->format('Y-m-d');
            $paymentRows = OwnerPayment::query()
                ->where('bus_id', $voucher->bus_id)
                ->where(function ($query) use ($voucher, $end): void {
                    $query->where('owner_voucher_id', $voucher->id)
                        ->orWhere(function ($q) use ($end): void {
                            $q->whereNull('owner_voucher_id')
                                ->whereDate('payment_date', '<=', $end);
                        });
                })
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get();
        }

        $payments = $paymentRows->map(fn ($payment) => [
            'payment_reference' => $payment->payment_reference,
            'payment_date' => $payment->payment_date->format('Y-m-d'),
            'amount' => (string) $payment->amount,
            'payment_mode' => $payment->payment_mode->label(),
            'collected_by_name' => $payment->collected_by_name,
            'is_advance' => $payment->owner_voucher_id === null,
        ])->all();

        $voucher->loadMissing([
            'owner:id,name,phone',
            'bus.currentRoute:id,route_name',
            'voucherBookings.booking:id,seat_numbers_summary,number_of_seats,route_name_snapshot,booking_type',
            'voucherBookings.booking.route:id,route_name',
        ]);

        $sleeperSeats = 0;
        $offlineSleeperSeats = 0;
        $onlineSleeperSeats = 0;
        $offlineSeatsComputed = 0;
        $onlineSeatsComputed = 0;
        $offlinePayableComputed = '0.00';
        $onlinePayableComputed = '0.00';

        /** @var array<string, array{route_name: string, offline_bookings: int, online_bookings: int, offline_seats: int, online_seats: int, total_seats: int, offline_payable: string, online_payable: string, total_payable: string}> $routeMap */
        $routeMap = [];

        foreach ($voucher->voucherBookings as $vb) {
            $summary = (string) ($vb->booking?->seat_numbers_summary ?? '');
            $isSitting = preg_match('/^\d+\s+Sitting\b/i', $summary) === 1;
            $seats = (int) $vb->number_of_seats_snapshot;
            $typeValue = $vb->booking_type_snapshot ?: ($vb->booking?->booking_type?->value ?? BookingType::DirectOffice->value);
            $isOnline = $typeValue === BookingType::OnlinePlatform->value;
            $payable = (string) $vb->net_owner_payable_snapshot;

            if (! $isSitting) {
                $sleeperSeats += $seats;
                if ($isOnline) {
                    $onlineSleeperSeats += $seats;
                } else {
                    $offlineSleeperSeats += $seats;
                }
            }

            if ($isOnline) {
                $onlineSeatsComputed += $seats;
                $onlinePayableComputed = MonetaryCalculator::add($onlinePayableComputed, $payable);
            } else {
                $offlineSeatsComputed += $seats;
                $offlinePayableComputed = MonetaryCalculator::add($offlinePayableComputed, $payable);
            }

            $routeName = trim((string) (
                $vb->route_name_snapshot
                ?: $vb->booking?->route_name_snapshot
                ?: $vb->booking?->route?->route_name
                ?: 'Route #'.$vb->route_id_snapshot
            ));
            $routeKey = mb_strtolower($routeName);

            if (! isset($routeMap[$routeKey])) {
                $routeMap[$routeKey] = [
                    'route_name' => $routeName,
                    'offline_bookings' => 0,
                    'online_bookings' => 0,
                    'offline_seats' => 0,
                    'online_seats' => 0,
                    'total_seats' => 0,
                    'offline_payable' => '0.00',
                    'online_payable' => '0.00',
                    'total_payable' => '0.00',
                ];
            }

            if ($isOnline) {
                $routeMap[$routeKey]['online_bookings']++;
                $routeMap[$routeKey]['online_seats'] += $seats;
                $routeMap[$routeKey]['online_payable'] = MonetaryCalculator::add($routeMap[$routeKey]['online_payable'], $payable);
            } else {
                $routeMap[$routeKey]['offline_bookings']++;
                $routeMap[$routeKey]['offline_seats'] += $seats;
                $routeMap[$routeKey]['offline_payable'] = MonetaryCalculator::add($routeMap[$routeKey]['offline_payable'], $payable);
            }

            $routeMap[$routeKey]['total_seats'] += $seats;
            $routeMap[$routeKey]['total_payable'] = MonetaryCalculator::add($routeMap[$routeKey]['total_payable'], $payable);
        }

        // Preserve consistent alphabetical order for Page 2+ Route-Wise summary
        ksort($routeMap);
        $routeBreakdown = array_values($routeMap);

        $hasVoucherSplit = MonetaryCalculator::cmp((string) $voucher->offline_owner_payable_total, '0.00') !== 0
            || MonetaryCalculator::cmp((string) $voucher->online_owner_payable_total, '0.00') !== 0
            || $voucher->voucherBookings->isEmpty();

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
            sleeperSeatsCount: $sleeperSeats,
            ownerPhone: $voucher->owner?->phone,
            assignedRoute: $voucher->bus?->currentRoute?->route_name,
            offlineOwnerPayableTotal: $hasVoucherSplit ? (string) $voucher->offline_owner_payable_total : $offlinePayableComputed,
            onlineOwnerPayableTotal: $hasVoucherSplit ? (string) $voucher->online_owner_payable_total : $onlinePayableComputed,
            offlineSeatsCount: $hasVoucherSplit ? (int) $voucher->offline_seats_count : $offlineSeatsComputed,
            onlineSeatsCount: $hasVoucherSplit ? (int) $voucher->online_seats_count : $onlineSeatsComputed,
            offlineSleeperSeatsCount: $offlineSleeperSeats,
            onlineSleeperSeatsCount: $onlineSleeperSeats,
            routeBreakdown: $routeBreakdown,
        );
    }

    public static function formatSleeperSittingSummary(int $sleeperCount, int $totalCount): string
    {
        $sittingCount = max(0, $totalCount - $sleeperCount);
        $parts = [];

        if ($sleeperCount > 0) {
            $parts[] = $sleeperCount.' '.($sleeperCount === 1 ? 'sleeper' : 'sleepers');
        }
        if ($sittingCount > 0) {
            $parts[] = $sittingCount.' sitting';
        }

        return $parts === [] ? '0' : implode(', ', $parts);
    }

    public function seatSummaryLabel(): string
    {
        return self::formatSleeperSittingSummary($this->sleeperSeatsCount, $this->totalSeatsCount);
    }

    public function offlineSeatSummaryLabel(): string
    {
        return self::formatSleeperSittingSummary($this->offlineSleeperSeatsCount, $this->offlineSeatsCount);
    }

    public function onlineSeatSummaryLabel(): string
    {
        return self::formatSleeperSittingSummary($this->onlineSleeperSeatsCount, $this->onlineSeatsCount);
    }
}
