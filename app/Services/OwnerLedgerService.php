<?php

namespace App\Services;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\OwnerVoucherSettlementStatus;
use App\Enums\OwnerVoucherStatus;
use App\Enums\SupplyItemCode;
use App\Enums\UpiProvider;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\DailyBusSupply;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Services\Support\MonetaryCalculator;
use App\Services\Support\ReferenceNumberGenerator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OwnerLedgerService
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
    ) {}

    /**
     * Live Owner Ledger projection (Direct Office & Agent bookings only; Other Office excluded).
     * Initial ledger starts at ₹0; prior unpaid vouchers display separately (DEC-S03, DEC-S04).
     *
     * @return array<string, mixed>
     */
    public function getOwnerSummary(
        int $ownerId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?int $busId = null
    ): array {
        $owner = BusOwner::findOrFail($ownerId);

        $bookingQuery = Booking::query()
            ->onlyOwnerPayable()
            ->where('owner_id', $owner->id);

        if ($busId !== null) {
            $bookingQuery->where('bus_id', $busId);
        }
        if ($fromDate !== null) {
            $bookingQuery->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $bookingQuery->whereDate('travel_date', '<=', $toDate);
        }

        $bookings = $bookingQuery->get([
            'id',
            'booking_type',
            'total_fare',
            'ldr_commission_amount',
            'agent_commission_amount',
            'platform_commission_amount',
            'owner_payable_before_supplies',
        ]);

        $grossFare = '0.00';
        $ldrCommission = '0.00';
        $offlineLdrCommission = '0.00';
        $onlineLdrCommission = '0.00';
        $agentCommission = '0.00';
        $platformCommission = '0.00';
        $netOwnerPayable = '0.00';
        $offlineNetOwnerPayable = '0.00';
        $onlineNetOwnerPayable = '0.00';
        $bookingIds = [];

        foreach ($bookings as $booking) {
            $bookingIds[] = $booking->id;
            $grossFare = MonetaryCalculator::add($grossFare, $booking->total_fare);
            $ldrCommission = MonetaryCalculator::add($ldrCommission, $booking->ldr_commission_amount);
            $agentCommission = MonetaryCalculator::add($agentCommission, $booking->agent_commission_amount);
            $platformCommission = MonetaryCalculator::add($platformCommission, $booking->platform_commission_amount);
            $netOwnerPayable = MonetaryCalculator::add($netOwnerPayable, $booking->owner_payable_before_supplies);

            if ($booking->booking_type === BookingType::OnlinePlatform) {
                $onlineLdrCommission = MonetaryCalculator::add($onlineLdrCommission, $booking->ldr_commission_amount);
                $onlineNetOwnerPayable = MonetaryCalculator::add($onlineNetOwnerPayable, $booking->owner_payable_before_supplies);
            } else {
                $offlineLdrCommission = MonetaryCalculator::add($offlineLdrCommission, $booking->ldr_commission_amount);
                $offlineNetOwnerPayable = MonetaryCalculator::add($offlineNetOwnerPayable, $booking->owner_payable_before_supplies);
            }
        }

        $supplyQuery = DailyBusSupply::query()
            ->join('supply_items', 'supply_items.id', '=', 'daily_bus_supplies.supply_item_id')
            ->where('daily_bus_supplies.owner_id', $owner->id)
            ->select('supply_items.code as item_code', 'daily_bus_supplies.total_amount');

        if ($busId !== null) {
            $supplyQuery->where('daily_bus_supplies.bus_id', $busId);
        }
        if ($fromDate !== null) {
            $supplyQuery->whereDate('daily_bus_supplies.issue_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $supplyQuery->whereDate('daily_bus_supplies.issue_date', '<=', $toDate);
        }

        $bedsheetDeductions = '0.00';
        $waterBottleDeductions = '0.00';
        $otherSupplyDeductions = '0.00';

        foreach ($supplyQuery->get() as $supply) {
            if ($supply->item_code === SupplyItemCode::BedsheetSet->value) {
                $bedsheetDeductions = MonetaryCalculator::add($bedsheetDeductions, $supply->total_amount);
            } elseif ($supply->item_code === SupplyItemCode::WaterBottleKit->value) {
                $waterBottleDeductions = MonetaryCalculator::add($waterBottleDeductions, $supply->total_amount);
            } else {
                $otherSupplyDeductions = MonetaryCalculator::add($otherSupplyDeductions, $supply->total_amount);
            }
        }

        $actualSuppliesTotal = MonetaryCalculator::add(
            MonetaryCalculator::add($bedsheetDeductions, $waterBottleDeductions),
            $otherSupplyDeductions
        );

        $finalOwnerPayable = MonetaryCalculator::sub($netOwnerPayable, $actualSuppliesTotal);
        $isNegativePayableFlagged = MonetaryCalculator::cmp($finalOwnerPayable, '0.00') < 0;

        $directOwnerReceipts = '0.00';
        if ($bookingIds !== []) {
            $receiptAmounts = BookingPayment::query()
                ->whereIn('booking_id', $bookingIds)
                ->where('collection_channel', BookingCollectionChannel::DirectOwnerDriver->value)
                ->pluck('amount');

            foreach ($receiptAmounts as $amount) {
                $directOwnerReceipts = MonetaryCalculator::add($directOwnerReceipts, $amount);
            }
        }

        $ownerPaymentQuery = OwnerPayment::query()->where('owner_id', $owner->id);
        if ($busId !== null) {
            $ownerPaymentQuery->where('bus_id', $busId);
        }
        if ($fromDate !== null) {
            $ownerPaymentQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $ownerPaymentQuery->whereDate('payment_date', '<=', $toDate);
        }

        $earlierOwnerPayments = '0.00';
        foreach ($ownerPaymentQuery->pluck('amount') as $amount) {
            $earlierOwnerPayments = MonetaryCalculator::add($earlierOwnerPayments, $amount);
        }

        $rawBalance = MonetaryCalculator::sub(
            MonetaryCalculator::sub($finalOwnerPayable, $directOwnerReceipts),
            $earlierOwnerPayments
        );

        $remainingPayable = MonetaryCalculator::maxZero($rawBalance);
        $agencyCommissionReceivable = '0.00';
        if (MonetaryCalculator::cmp($rawBalance, '0.00') < 0 && MonetaryCalculator::cmp($directOwnerReceipts, '0.00') > 0) {
            $agencyCommissionReceivable = MonetaryCalculator::negate($rawBalance);
        }

        // Prior unpaid finalized voucher balances displayed separately (DEC-S04)
        $priorUnpaidVoucherQuery = OwnerVoucher::query()
            ->where('owner_id', $owner->id)
            ->where('workflow_status', OwnerVoucherStatus::Finalized->value)
            ->where('settlement_status', OwnerVoucherSettlementStatus::NotSettled->value);

        if ($busId !== null) {
            $priorUnpaidVoucherQuery->where('bus_id', $busId);
        }

        $priorUnpaidVoucherBalance = '0.00';
        foreach ($priorUnpaidVoucherQuery->pluck('remaining_payable') as $voucherRem) {
            $priorUnpaidVoucherBalance = MonetaryCalculator::add(
                $priorUnpaidVoucherBalance,
                MonetaryCalculator::maxZero($voucherRem)
            );
        }

        return [
            'owner_id' => $owner->id,
            'owner_name' => $owner->name,
            'gross_fare' => $grossFare,
            'ldr_commission' => $ldrCommission,
            'offline_ldr_commission' => $offlineLdrCommission,
            'online_ldr_commission' => $onlineLdrCommission,
            'agent_commission' => $agentCommission,
            'platform_commission' => $platformCommission,
            'net_owner_payable' => $netOwnerPayable,
            'offline_net_owner_payable' => $offlineNetOwnerPayable,
            'online_net_owner_payable' => $onlineNetOwnerPayable,
            'bedsheet_deductions' => $bedsheetDeductions,
            'water_bottle_deductions' => $waterBottleDeductions,
            'actual_supplies_deductions' => $actualSuppliesTotal,
            'final_owner_payable' => $finalOwnerPayable,
            'is_negative_payable_flagged' => $isNegativePayableFlagged,
            'direct_owner_receipts' => $directOwnerReceipts,
            'earlier_owner_payments' => $earlierOwnerPayments,
            'remaining_payable' => $remainingPayable,
            'agency_commission_receivable' => $agencyCommissionReceivable,
            'prior_unpaid_voucher_balance' => $priorUnpaidVoucherBalance,
        ];
    }

    /**
     * Record a pre-voucher partial or voucher-linked Owner payout (DEC-S01, DEC-S02).
     */
    public function recordPayment(array $data, mixed $actor): OwnerPayment
    {
        return DB::transaction(function () use ($data, $actor): OwnerPayment {
            $bus = Bus::with('owner')->findOrFail((int) ($data['bus_id'] ?? 0));
            $owner = ! empty($data['owner_id'])
                ? BusOwner::findOrFail((int) $data['owner_id'])
                : $bus->owner;

            $amount = MonetaryCalculator::normalize($data['amount'] ?? '0');
            if (! MonetaryCalculator::isPositive($amount)) {
                throw new InvalidArgumentException('Owner payment amount must be greater than zero.');
            }

            $mode = $this->normalizePaymentMode($data['payment_mode'] ?? null);
            $upiProvider = $this->normalizeUpiProvider($mode, $data['upi_provider'] ?? null);
            $paymentDate = $this->normalizeDate($data['payment_date'] ?? now()->format('Y-m-d'));

            $voucher = null;
            if (! empty($data['owner_voucher_id'])) {
                $voucher = OwnerVoucher::query()->lockForUpdate()->findOrFail((int) $data['owner_voucher_id']);
                if ((int) $voucher->bus_id !== (int) $bus->id) {
                    throw new InvalidArgumentException('Owner payout Bus must match the selected Owner Voucher Bus.');
                }
            }

            $payment = OwnerPayment::create([
                'payment_reference' => $this->references->ownerPaymentReference(),
                'owner_id' => $owner->id,
                'bus_id' => $bus->id,
                'owner_voucher_id' => $voucher?->id,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'payment_mode' => $mode,
                'upi_provider' => $upiProvider,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'collected_by_name' => isset($data['collected_by_name']) && trim((string) $data['collected_by_name']) !== ''
                    ? trim((string) $data['collected_by_name'])
                    : null,
                'bus_number_snapshot' => $bus->bus_number,
                'owner_name_snapshot' => $owner->name,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            if ($voucher !== null) {
                $totalPaid = '0.00';
                foreach (OwnerPayment::where('owner_voucher_id', $voucher->id)->pluck('amount') as $amt) {
                    $totalPaid = MonetaryCalculator::add($totalPaid, $amt);
                }

                $newRemaining = MonetaryCalculator::sub(
                    MonetaryCalculator::sub($voucher->final_owner_payable, $voucher->direct_owner_receipts_total),
                    $totalPaid
                );

                $voucher->update([
                    'earlier_owner_payments_total' => $totalPaid,
                    'remaining_payable' => MonetaryCalculator::maxZero($newRemaining),
                    'settlement_status' => MonetaryCalculator::cmp($newRemaining, '0.00') <= 0
                        ? OwnerVoucherSettlementStatus::Settled
                        : OwnerVoucherSettlementStatus::NotSettled,
                ]);
            }

            return $payment;
        });
    }

    private function normalizePaymentMode(BookingPaymentMode|string|null $mode): BookingPaymentMode
    {
        if ($mode instanceof BookingPaymentMode) {
            return $mode;
        }
        if (is_string($mode)) {
            $resolved = BookingPaymentMode::tryFrom(trim($mode));
            if ($resolved !== null) {
                return $resolved;
            }
        }

        throw new InvalidArgumentException('Invalid owner payment mode.');
    }

    private function normalizeUpiProvider(BookingPaymentMode $mode, UpiProvider|string|null $provider): ?UpiProvider
    {
        if ($provider === null || $provider === '') {
            return null;
        }
        if ($mode !== BookingPaymentMode::Upi) {
            throw new InvalidArgumentException('UPI provider is only valid for UPI payouts.');
        }
        if ($provider instanceof UpiProvider) {
            return $provider;
        }

        return UpiProvider::tryFrom(trim((string) $provider))
            ?? throw new InvalidArgumentException('Invalid UPI provider.');
    }

    private function normalizeDate(mixed $date): string
    {
        $value = trim((string) $date);
        if ($value === '' || strtotime($value) === false) {
            throw new InvalidArgumentException('Payment date must be valid.');
        }

        return date('Y-m-d', strtotime($value));
    }
}
