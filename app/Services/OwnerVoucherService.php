<?php

namespace App\Services;

use App\DTOs\OwnerVoucherPdfDto;
use App\Enums\BookingCollectionChannel;
use App\Enums\BookingType;
use App\Enums\OwnerVoucherPeriod;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Enums\SupplyItemCode;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Models\DailyBusSupply;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Models\OwnerVoucherBooking;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use App\Services\Support\ReferenceNumberGenerator;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OwnerVoucherService
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
    ) {}

    /**
     * Resolve voucher start/end dates for Last 7 Days, Last 10 Days, One Month, or Custom.
     *
     * @return array{period_type: OwnerVoucherPeriod, start_date: string, end_date: string}
     */
    public function resolvePeriodDates(
        OwnerVoucherPeriod|string $periodType,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $anchorDate = null
    ): array {
        $period = $periodType instanceof OwnerVoucherPeriod
            ? $periodType
            : (OwnerVoucherPeriod::tryFrom(trim((string) $periodType)) ?? throw new InvalidArgumentException('Invalid voucher period type.'));

        if ($startDate !== null && $endDate !== null) {
            $start = Carbon::parse($startDate)->format('Y-m-d');
            $end = Carbon::parse($endDate)->format('Y-m-d');
            if ($start > $end) {
                throw new InvalidArgumentException('Period start date cannot be after period end date.');
            }

            return ['period_type' => $period, 'start_date' => $start, 'end_date' => $end];
        }

        $anchor = $anchorDate ? Carbon::parse($anchorDate) : Carbon::today();
        $end = $anchor->copy()->format('Y-m-d');

        $start = match ($period) {
            OwnerVoucherPeriod::Last7Days => $anchor->copy()->subDays(6)->format('Y-m-d'),
            OwnerVoucherPeriod::Last10Days => $anchor->copy()->subDays(9)->format('Y-m-d'),
            OwnerVoucherPeriod::OneMonth => $anchor->copy()->subMonthNoOverflow()->addDay()->format('Y-m-d'),
            OwnerVoucherPeriod::Custom => throw new InvalidArgumentException('Custom voucher period requires start_date and end_date.'),
        };

        return [
            'period_type' => $period,
            'start_date' => $start,
            'end_date' => $end,
        ];
    }

    /**
     * Preview per-bus voucher calculations, exact duplicate status (DEC-V02),
     * and non-blocking custom overlap advisory (ADR-DB-12).
     *
     * @return array<string, mixed>
     */
    public function preview(
        int $busId,
        OwnerVoucherPeriod|string $periodType,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $excludeVoucherId = null
    ): array {
        $bus = Bus::with('owner')->findOrFail($busId);
        $resolved = $this->resolvePeriodDates($periodType, $startDate, $endDate);
        $start = $resolved['start_date'];
        $end = $resolved['end_date'];

        $exactDuplicate = OwnerVoucher::query()
            ->where('bus_id', $bus->id)
            ->whereDate('period_start_date', $start)
            ->whereDate('period_end_date', $end)
            ->when($excludeVoucherId !== null, fn ($q) => $q->where('id', '!=', $excludeVoucherId))
            ->first();

        $overlapWarnings = OwnerVoucher::query()
            ->where('bus_id', $bus->id)
            ->whereDate('period_start_date', '<=', $end)
            ->whereDate('period_end_date', '>=', $start)
            ->when($excludeVoucherId !== null, fn ($q) => $q->where('id', '!=', $excludeVoucherId))
            ->when($exactDuplicate !== null, fn ($q) => $q->where('id', '!=', $exactDuplicate->id))
            ->orderBy('period_start_date')
            ->get(['id', 'voucher_number', 'period_start_date', 'period_end_date', 'workflow_status'])
            ->all();

        $aggregates = $this->computePeriodAggregates($bus->id, $start, $end, $excludeVoucherId);

        return [
            'bus' => $bus,
            'period_type' => $resolved['period_type'],
            'period_start_date' => $start,
            'period_end_date' => $end,
            'already_exists' => $exactDuplicate !== null,
            'existing_voucher' => $exactDuplicate,
            'overlap_warnings' => $overlapWarnings,
            ...$aggregates,
        ];
    }

    /**
     * Create a Draft per-bus Owner Voucher (blocks exact duplicate period per DEC-V02).
     */
    public function createDraft(array $data, User $actor): OwnerVoucher
    {
        return DB::transaction(function () use ($data, $actor): OwnerVoucher {
            $bus = Bus::with('owner')->lockForUpdate()->findOrFail((int) ($data['bus_id'] ?? 0));
            $resolved = $this->resolvePeriodDates(
                $data['period_type'] ?? OwnerVoucherPeriod::Custom,
                $data['period_start_date'] ?? null,
                $data['period_end_date'] ?? null,
                $data['anchor_date'] ?? null
            );

            $start = $resolved['start_date'];
            $end = $resolved['end_date'];

            $exists = OwnerVoucher::query()
                ->where('bus_id', $bus->id)
                ->whereDate('period_start_date', $start)
                ->whereDate('period_end_date', $end)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw new DomainException("An Owner Voucher already exists for Bus [{$bus->bus_number}] covering {$start} to {$end}.");
            }

            $aggregates = $this->computePeriodAggregates($bus->id, $start, $end, null, true);
            $issueDate = ! empty($data['issue_date']) ? Carbon::parse((string) $data['issue_date'])->format('Y-m-d') : now()->format('Y-m-d');

            $voucher = OwnerVoucher::create([
                'voucher_number' => $this->references->ownerVoucherNumber($bus->bus_number),
                'bus_id' => $bus->id,
                'owner_id' => $bus->owner_id,
                'period_type' => $resolved['period_type'],
                'period_start_date' => $start,
                'period_end_date' => $end,
                'workflow_status' => OwnerVoucherStatus::Draft,
                'settlement_status' => MonetaryCalculator::cmp($aggregates['remaining_payable'], '0.00') <= 0
                    ? OwnerVoucherSettlementStatus::Settled
                    : OwnerVoucherSettlementStatus::NotSettled,
                'bus_number_snapshot' => $bus->bus_number,
                'owner_name_snapshot' => $bus->owner->name,
                'routes_summary_snapshot' => $aggregates['routes_summary_snapshot'],
                'total_trips_count' => $aggregates['total_trips_count'],
                'total_seats_count' => $aggregates['total_seats_count'],
                'offline_seats_count' => $aggregates['offline_seats_count'],
                'online_seats_count' => $aggregates['online_seats_count'],
                'gross_fare_total' => $aggregates['gross_fare_total'],
                'ldr_commission_total' => $aggregates['ldr_commission_total'],
                'agent_commission_total' => $aggregates['agent_commission_total'],
                'platform_commission_total' => $aggregates['platform_commission_total'],
                'net_owner_payable' => $aggregates['net_owner_payable'],
                'offline_owner_payable_total' => $aggregates['offline_owner_payable_total'],
                'online_owner_payable_total' => $aggregates['online_owner_payable_total'],
                'bedsheet_qty' => $aggregates['bedsheet_qty'],
                'bedsheet_deduction_total' => $aggregates['bedsheet_deduction_total'],
                'water_bottle_qty' => $aggregates['water_bottle_qty'],
                'water_bottle_deduction_total' => $aggregates['water_bottle_deduction_total'],
                'final_owner_payable' => $aggregates['final_owner_payable'],
                'direct_owner_receipts_total' => $aggregates['direct_owner_receipts_total'],
                'earlier_owner_payments_total' => $aggregates['earlier_owner_payments_total'],
                'remaining_payable' => $aggregates['remaining_payable'],
                'is_negative_payable_flagged' => $aggregates['is_negative_payable_flagged'],
                'issue_date' => $issueDate,
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncBookingSnapshots($voucher->id, $aggregates['bookings']);

            return $voucher->fresh(['bus', 'owner', 'voucherBookings', 'ownerPayments']);
        });
    }

    /**
     * Finalize a Draft or Reopened voucher, freezing its snapshot per DEC-SP04 Option A
     * and linking eligible pre-voucher payouts without duplicating rows.
     */
    public function finalize(int $voucherId, User $admin): OwnerVoucher
    {
        return DB::transaction(function () use ($voucherId, $admin): OwnerVoucher {
            $voucher = OwnerVoucher::query()->lockForUpdate()->findOrFail($voucherId);

            if ($voucher->workflow_status === OwnerVoucherStatus::Finalized) {
                throw new DomainException("Voucher [{$voucher->voucher_number}] is already Finalized.");
            }

            $bus = Bus::with('owner')->findOrFail($voucher->bus_id);
            $start = $voucher->period_start_date->format('Y-m-d');
            $end = $voucher->period_end_date->format('Y-m-d');

            $aggregates = $this->computePeriodAggregates($bus->id, $start, $end, $voucher->id, true);

            // Attach unlinked pre-voucher payouts for this Bus up to period end without creating duplicate rows
            $eligibleUnlinkedIds = $aggregates['eligible_unlinked_payment_ids'];
            if ($eligibleUnlinkedIds !== []) {
                OwnerPayment::whereIn('id', $eligibleUnlinkedIds)->update([
                    'owner_voucher_id' => $voucher->id,
                ]);
            }

            $this->syncBookingSnapshots($voucher->id, $aggregates['bookings']);

            $voucher->update([
                'workflow_status' => OwnerVoucherStatus::Finalized,
                'settlement_status' => MonetaryCalculator::cmp($aggregates['remaining_payable'], '0.00') <= 0
                    ? OwnerVoucherSettlementStatus::Settled
                    : OwnerVoucherSettlementStatus::NotSettled,
                'routes_summary_snapshot' => $aggregates['routes_summary_snapshot'],
                'total_trips_count' => $aggregates['total_trips_count'],
                'total_seats_count' => $aggregates['total_seats_count'],
                'offline_seats_count' => $aggregates['offline_seats_count'],
                'online_seats_count' => $aggregates['online_seats_count'],
                'gross_fare_total' => $aggregates['gross_fare_total'],
                'ldr_commission_total' => $aggregates['ldr_commission_total'],
                'agent_commission_total' => $aggregates['agent_commission_total'],
                'platform_commission_total' => $aggregates['platform_commission_total'],
                'net_owner_payable' => $aggregates['net_owner_payable'],
                'offline_owner_payable_total' => $aggregates['offline_owner_payable_total'],
                'online_owner_payable_total' => $aggregates['online_owner_payable_total'],
                'bedsheet_qty' => $aggregates['bedsheet_qty'],
                'bedsheet_deduction_total' => $aggregates['bedsheet_deduction_total'],
                'water_bottle_qty' => $aggregates['water_bottle_qty'],
                'water_bottle_deduction_total' => $aggregates['water_bottle_deduction_total'],
                'final_owner_payable' => $aggregates['final_owner_payable'],
                'direct_owner_receipts_total' => $aggregates['direct_owner_receipts_total'],
                'earlier_owner_payments_total' => $aggregates['earlier_owner_payments_total'],
                'remaining_payable' => $aggregates['remaining_payable'],
                'is_negative_payable_flagged' => $aggregates['is_negative_payable_flagged'],
                'finalized_at' => now(),
                'finalized_by' => $admin->id,
            ]);

            return $voucher->fresh(['bus', 'owner', 'voucherBookings', 'ownerPayments']);
        });
    }

    /**
     * Admin-only reopen (DEC-S05, DEC-SP04). Keeps earlier owner_payments completely intact with zero duplication.
     */
    public function reopen(int $voucherId, User $admin, ?string $reason = null): OwnerVoucher
    {
        if (! $admin->hasRole('Admin')) {
            throw new DomainException('Only Admin can reopen a Finalized Owner Voucher.');
        }

        return DB::transaction(function () use ($voucherId, $admin, $reason): OwnerVoucher {
            $voucher = OwnerVoucher::query()->lockForUpdate()->findOrFail($voucherId);
            if ($voucher->workflow_status !== OwnerVoucherStatus::Finalized) {
                throw new DomainException("Only Finalized vouchers can be reopened (current status: {$voucher->workflow_status->value}).");
            }

            $voucher->update([
                'workflow_status' => OwnerVoucherStatus::Reopened,
                'reopened_at' => now(),
                'reopened_by' => $admin->id,
                'reopen_reason' => $reason,
            ]);

            return $voucher->fresh(['bus', 'owner', 'voucherBookings', 'ownerPayments']);
        });
    }

    /**
     * Admin-only permanent deletion of a Finalized Owner Voucher record.
     * Preserves all underlying bookings, booking payments, supplies, and owner payments.
     * Unlinks associated owner_payments so the voucher can be recreated for the same period.
     *
     * @return array{voucher_number: string, bus_number: string, unlinked_payments_count: int}
     */
    public function deleteFinalized(int $voucherId, User $admin): array
    {
        if (! $admin->hasRole('Admin')) {
            throw new DomainException('Only Admin can delete a Finalized Owner Voucher.');
        }

        return DB::transaction(function () use ($voucherId): array {
            $voucher = OwnerVoucher::query()->lockForUpdate()->findOrFail($voucherId);

            if ($voucher->workflow_status !== OwnerVoucherStatus::Finalized) {
                throw new DomainException("Only Finalized owner vouchers can be deleted (current status: {$voucher->workflow_status->value}).");
            }

            $voucherNumber = $voucher->voucher_number;
            $busNumber = $voucher->bus_number_snapshot;

            // Unlink owner payments (do NOT delete any payment records)
            $unlinkedPaymentsCount = OwnerPayment::where('owner_voucher_id', $voucher->id)
                ->update(['owner_voucher_id' => null]);

            // Remove only voucher snapshot join rows (bookings, seats, supplies, payments stay intact)
            OwnerVoucherBooking::where('owner_voucher_id', $voucher->id)->delete();

            $voucher->delete();

            return [
                'voucher_number' => $voucherNumber,
                'bus_number' => $busNumber,
                'unlinked_payments_count' => $unlinkedPaymentsCount,
            ];
        });
    }

    public function toPdfDto(OwnerVoucher $voucher): OwnerVoucherPdfDto
    {
        return OwnerVoucherPdfDto::fromVoucher($voucher);
    }

    /**
     * Return all linked payouts plus (for Draft/Reopened) unlinked advances covered up to period_end_date.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, OwnerPayment>
     */
    public function getApplicablePayments(OwnerVoucher $voucher): \Illuminate\Database\Eloquent\Collection
    {
        $end = $voucher->period_end_date->format('Y-m-d');

        if ($voucher->workflow_status === OwnerVoucherStatus::Finalized) {
            return $voucher->ownerPayments()
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get();
        }

        return OwnerPayment::query()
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

    /**
     * Refresh voucher aggregates after a booking is permanently cancelled/deleted.
     * Preserves frozen supply deductions & earlier owner payments on Finalized vouchers,
     * while stripping the cancelled booking from every affected voucher.
     *
     * @param  array<int, int>  $voucherIds
     */
    public function refreshVouchersAfterBookingDeletion(array $voucherIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $voucherIds)));

        foreach ($uniqueIds as $voucherId) {
            $voucher = OwnerVoucher::query()->lockForUpdate()->find($voucherId);
            if ($voucher === null) {
                continue;
            }

            $start = $voucher->period_start_date->format('Y-m-d');
            $end = $voucher->period_end_date->format('Y-m-d');
            $aggregates = $this->computePeriodAggregates($voucher->bus_id, $start, $end, $voucher->id, true);

            $this->syncBookingSnapshots($voucher->id, $aggregates['bookings']);

            if ($voucher->workflow_status === OwnerVoucherStatus::Finalized) {
                // Keep finalized voucher's frozen supply deductions unchanged; recompute booking & direct-receipt totals
                $bedsheetDeduction = (string) $voucher->bedsheet_deduction_total;
                $waterDeduction = (string) $voucher->water_bottle_deduction_total;
                $finalOwnerPayable = MonetaryCalculator::sub(
                    $aggregates['net_owner_payable'],
                    MonetaryCalculator::add($bedsheetDeduction, $waterDeduction)
                );
                $earlierPayments = (string) $voucher->earlier_owner_payments_total;
                $rawRemaining = MonetaryCalculator::sub(
                    MonetaryCalculator::sub($finalOwnerPayable, $aggregates['direct_owner_receipts_total']),
                    $earlierPayments
                );

                $voucher->update([
                    'routes_summary_snapshot' => $aggregates['routes_summary_snapshot'],
                    'total_trips_count' => $aggregates['total_trips_count'],
                    'total_seats_count' => $aggregates['total_seats_count'],
                    'offline_seats_count' => $aggregates['offline_seats_count'],
                    'online_seats_count' => $aggregates['online_seats_count'],
                    'gross_fare_total' => $aggregates['gross_fare_total'],
                    'ldr_commission_total' => $aggregates['ldr_commission_total'],
                    'agent_commission_total' => $aggregates['agent_commission_total'],
                    'platform_commission_total' => $aggregates['platform_commission_total'],
                    'net_owner_payable' => $aggregates['net_owner_payable'],
                    'offline_owner_payable_total' => $aggregates['offline_owner_payable_total'],
                    'online_owner_payable_total' => $aggregates['online_owner_payable_total'],
                    'final_owner_payable' => $finalOwnerPayable,
                    'direct_owner_receipts_total' => $aggregates['direct_owner_receipts_total'],
                    'remaining_payable' => MonetaryCalculator::maxZero($rawRemaining),
                    'is_negative_payable_flagged' => MonetaryCalculator::cmp($finalOwnerPayable, '0.00') < 0,
                    'settlement_status' => MonetaryCalculator::cmp($rawRemaining, '0.00') <= 0
                        ? OwnerVoucherSettlementStatus::Settled
                        : OwnerVoucherSettlementStatus::NotSettled,
                ]);
            } else {
                $voucher->update([
                    'routes_summary_snapshot' => $aggregates['routes_summary_snapshot'],
                    'total_trips_count' => $aggregates['total_trips_count'],
                    'total_seats_count' => $aggregates['total_seats_count'],
                    'offline_seats_count' => $aggregates['offline_seats_count'],
                    'online_seats_count' => $aggregates['online_seats_count'],
                    'gross_fare_total' => $aggregates['gross_fare_total'],
                    'ldr_commission_total' => $aggregates['ldr_commission_total'],
                    'agent_commission_total' => $aggregates['agent_commission_total'],
                    'platform_commission_total' => $aggregates['platform_commission_total'],
                    'net_owner_payable' => $aggregates['net_owner_payable'],
                    'offline_owner_payable_total' => $aggregates['offline_owner_payable_total'],
                    'online_owner_payable_total' => $aggregates['online_owner_payable_total'],
                    'bedsheet_qty' => $aggregates['bedsheet_qty'],
                    'bedsheet_deduction_total' => $aggregates['bedsheet_deduction_total'],
                    'water_bottle_qty' => $aggregates['water_bottle_qty'],
                    'water_bottle_deduction_total' => $aggregates['water_bottle_deduction_total'],
                    'final_owner_payable' => $aggregates['final_owner_payable'],
                    'direct_owner_receipts_total' => $aggregates['direct_owner_receipts_total'],
                    'earlier_owner_payments_total' => $aggregates['earlier_owner_payments_total'],
                    'remaining_payable' => $aggregates['remaining_payable'],
                    'is_negative_payable_flagged' => $aggregates['is_negative_payable_flagged'],
                    'settlement_status' => MonetaryCalculator::cmp($aggregates['remaining_payable'], '0.00') <= 0
                        ? OwnerVoucherSettlementStatus::Settled
                        : OwnerVoucherSettlementStatus::NotSettled,
                ]);
            }
        }
    }

    /**
     * Compute period metrics for Direct Office & Agent bookings on a single Bus.
     *
     * @return array<string, mixed>
     */
    private function computePeriodAggregates(
        int $busId,
        string $start,
        string $end,
        ?int $voucherId = null,
        bool $lock = false
    ): array {
        $bookingQuery = Booking::query()
            ->onlyOwnerPayable()
            ->where('bus_id', $busId)
            ->whereDate('travel_date', '>=', $start)
            ->whereDate('travel_date', '<=', $end)
            ->orderBy('travel_date')
            ->orderBy('id');

        if ($lock) {
            $bookingQuery->lockForUpdate();
        }

        $bookings = $bookingQuery->get();

        $distinctTrips = [];
        $distinctRoutes = [];
        $totalSeats = 0;
        $offlineSeats = 0;
        $onlineSeats = 0;
        $sleeperSeats = 0;
        $sittingSeats = 0;
        $grossFare = '0.00';
        $ldrCommission = '0.00';
        $agentCommission = '0.00';
        $platformCommission = '0.00';
        $netOwnerPayable = '0.00';
        $offlineOwnerPayable = '0.00';
        $onlineOwnerPayable = '0.00';
        $bookingIds = [];

        foreach ($bookings as $booking) {
            $bookingIds[] = $booking->id;
            $tripKey = $booking->bus_id.'|'.$booking->travel_date->format('Y-m-d').'|'.$booking->route_id;
            $distinctTrips[$tripKey] = true;
            $distinctRoutes[$booking->route_name_snapshot] = true;
            $seatsCount = (int) $booking->number_of_seats;
            $totalSeats += $seatsCount;
            $seatSummaryText = (string) $booking->seat_numbers_summary;
            if (\App\DTOs\OwnerVoucherPdfDto::classifyVoucherSeatType($seatsCount, $seatSummaryText) === 'sitting') {
                $sittingSeats += $seatsCount;
            } else {
                $sleeperSeats += $seatsCount;
            }

            $grossFare = MonetaryCalculator::add($grossFare, $booking->total_fare);
            $ldrCommission = MonetaryCalculator::add($ldrCommission, $booking->ldr_commission_amount);
            $agentCommission = MonetaryCalculator::add($agentCommission, $booking->agent_commission_amount);
            $platformCommission = MonetaryCalculator::add($platformCommission, $booking->platform_commission_amount);
            $netOwnerPayable = MonetaryCalculator::add($netOwnerPayable, $booking->owner_payable_before_supplies);

            if ($booking->booking_type === BookingType::OnlinePlatform) {
                $onlineSeats += $seatsCount;
                $onlineOwnerPayable = MonetaryCalculator::add($onlineOwnerPayable, $booking->owner_payable_before_supplies);
            } else {
                $offlineSeats += $seatsCount;
                $offlineOwnerPayable = MonetaryCalculator::add($offlineOwnerPayable, $booking->owner_payable_before_supplies);
            }
        }

        $supplyQuery = DailyBusSupply::query()
            ->join('supply_items', 'supply_items.id', '=', 'daily_bus_supplies.supply_item_id')
            ->where('daily_bus_supplies.bus_id', $busId)
            ->whereDate('daily_bus_supplies.issue_date', '>=', $start)
            ->whereDate('daily_bus_supplies.issue_date', '<=', $end)
            ->select('supply_items.code as item_code', 'daily_bus_supplies.quantity', 'daily_bus_supplies.total_amount');

        if ($lock) {
            $supplyQuery->lockForUpdate();
        }

        $bedsheetQty = 0;
        $bedsheetTotal = '0.00';
        $waterQty = 0;
        $waterTotal = '0.00';

        foreach ($supplyQuery->get() as $supply) {
            if ($supply->item_code === SupplyItemCode::BedsheetSet->value) {
                $bedsheetQty += (int) $supply->quantity;
                $bedsheetTotal = MonetaryCalculator::add($bedsheetTotal, $supply->total_amount);
            } elseif ($supply->item_code === SupplyItemCode::WaterBottleKit->value) {
                $waterQty += (int) $supply->quantity;
                $waterTotal = MonetaryCalculator::add($waterTotal, $supply->total_amount);
            }
        }

        $totalSupplies = MonetaryCalculator::add($bedsheetTotal, $waterTotal);
        $finalOwnerPayable = MonetaryCalculator::sub($netOwnerPayable, $totalSupplies);
        $isNegativeFlagged = MonetaryCalculator::cmp($finalOwnerPayable, '0.00') < 0;

        $directOwnerReceipts = '0.00';
        if ($bookingIds !== []) {
            $receiptsQuery = BookingPayment::query()
                ->whereIn('booking_id', $bookingIds)
                ->where('collection_channel', BookingCollectionChannel::DirectOwnerDriver->value);

            if ($lock) {
                $receiptsQuery->lockForUpdate();
            }

            foreach ($receiptsQuery->pluck('amount') as $amt) {
                $directOwnerReceipts = MonetaryCalculator::add($directOwnerReceipts, $amt);
            }
        }

        // Gather payouts already linked to this voucher + eligible unlinked pre-voucher payouts
        $paymentsQuery = OwnerPayment::query()
            ->where('bus_id', $busId)
            ->where(function ($query) use ($voucherId, $end): void {
                $query->where(function ($q) use ($end): void {
                    $q->whereNull('owner_voucher_id')
                        ->whereDate('payment_date', '<=', $end);
                });

                if ($voucherId !== null) {
                    $query->orWhere('owner_voucher_id', $voucherId);
                }
            });

        if ($lock) {
            $paymentsQuery->lockForUpdate();
        }

        $earlierPaymentsTotal = '0.00';
        $eligibleUnlinkedIds = [];
        $earlierPaymentItems = [];

        foreach ($paymentsQuery->orderBy('payment_date')->orderBy('id')->get([
            'id',
            'owner_voucher_id',
            'payment_reference',
            'payment_date',
            'amount',
            'payment_mode',
            'transaction_reference',
            'collected_by_name',
        ]) as $ownerPayment) {
            $earlierPaymentsTotal = MonetaryCalculator::add($earlierPaymentsTotal, $ownerPayment->amount);
            if ($ownerPayment->owner_voucher_id === null) {
                $eligibleUnlinkedIds[] = $ownerPayment->id;
            }
            $earlierPaymentItems[] = [
                'id' => $ownerPayment->id,
                'payment_reference' => $ownerPayment->payment_reference,
                'payment_date' => $ownerPayment->payment_date->format('Y-m-d'),
                'amount' => (string) $ownerPayment->amount,
                'payment_mode' => $ownerPayment->payment_mode->label(),
                'transaction_reference' => $ownerPayment->transaction_reference,
                'collected_by_name' => $ownerPayment->collected_by_name,
                'is_advance' => $ownerPayment->owner_voucher_id === null,
            ];
        }

        $rawRemaining = MonetaryCalculator::sub(
            MonetaryCalculator::sub($finalOwnerPayable, $directOwnerReceipts),
            $earlierPaymentsTotal
        );

        return [
            'bookings' => $bookings,
            'routes_summary_snapshot' => implode(', ', array_keys($distinctRoutes)),
            'total_trips_count' => count($distinctTrips),
            'total_seats_count' => $totalSeats,
            'offline_seats_count' => $offlineSeats,
            'online_seats_count' => $onlineSeats,
            'sleeper_seats_count' => $sleeperSeats,
            'sitting_seats_count' => $sittingSeats,
            'gross_fare_total' => $grossFare,
            'ldr_commission_total' => $ldrCommission,
            'agent_commission_total' => $agentCommission,
            'platform_commission_total' => $platformCommission,
            'net_owner_payable' => $netOwnerPayable,
            'offline_owner_payable_total' => $offlineOwnerPayable,
            'online_owner_payable_total' => $onlineOwnerPayable,
            'bedsheet_qty' => $bedsheetQty,
            'bedsheet_deduction_total' => $bedsheetTotal,
            'water_bottle_qty' => $waterQty,
            'water_bottle_deduction_total' => $waterTotal,
            'final_owner_payable' => $finalOwnerPayable,
            'direct_owner_receipts_total' => $directOwnerReceipts,
            'earlier_owner_payments_total' => $earlierPaymentsTotal,
            'remaining_payable' => MonetaryCalculator::maxZero($rawRemaining),
            'is_negative_payable_flagged' => $isNegativeFlagged,
            'eligible_unlinked_payment_ids' => $eligibleUnlinkedIds,
            'earlier_payment_items' => $earlierPaymentItems,
        ];
    }

    /**
     * @param  iterable<int, Booking>  $bookings
     */
    private function syncBookingSnapshots(int $voucherId, iterable $bookings): void
    {
        OwnerVoucherBooking::where('owner_voucher_id', $voucherId)->delete();

        $now = now();
        $rows = [];
        foreach ($bookings as $booking) {
            $rows[] = [
                'owner_voucher_id' => $voucherId,
                'booking_id' => $booking->id,
                'booking_reference_snapshot' => $booking->booking_reference,
                'booking_type_snapshot' => $booking->booking_type->value,
                'online_platform_name_snapshot' => $booking->online_platform_name,
                'travel_date_snapshot' => $booking->travel_date->format('Y-m-d'),
                'route_id_snapshot' => $booking->route_id,
                'route_name_snapshot' => $booking->route_name_snapshot,
                'number_of_seats_snapshot' => $booking->number_of_seats,
                'gross_fare_snapshot' => $booking->total_fare,
                'ldr_commission_snapshot' => $booking->ldr_commission_amount,
                'agent_commission_snapshot' => $booking->agent_commission_amount,
                'platform_commission_snapshot' => $booking->platform_commission_amount,
                'net_owner_payable_snapshot' => $booking->owner_payable_before_supplies,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            OwnerVoucherBooking::insert($rows);
        }
    }
}
