<?php

namespace App\Services;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\CustomerCreditStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\BusOwner;
use App\Models\CustomerCredit;
use App\Models\OfficeExpense;
use App\Models\OtherOffice;
use App\Services\Support\MonetaryCalculator;

class DashboardAnalyticsService
{
    public function __construct(
        private readonly OwnerLedgerService $ownerLedger,
        private readonly OtherOfficeLedgerService $otherOfficeLedger,
    ) {}

    /**
     * Real-DB KPIs and financial breakdowns separating all 7 accounting metrics.
     * Excludes Agent 10% and Other Office 90% from LDR Commission Income.
     * Excludes Direct Owner/Driver receipts from Office Collection.
     * Nets reversed/replacement payments cleanly with zero double counting.
     *
     * @return array<string, mixed>
     */
    public function getSummary(?string $fromDate = null, ?string $toDate = null): array
    {
        $bookingQuery = Booking::query();
        if ($fromDate !== null) {
            $bookingQuery->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $bookingQuery->whereDate('travel_date', '<=', $toDate);
        }

        $bookings = $bookingQuery->get([
            'id',
            'booking_type',
            'number_of_seats',
            'total_fare',
            'ldr_commission_amount',
            'agent_commission_amount',
            'platform_commission_amount',
            'other_office_share_amount',
        ]);

        $totalBookings = $bookings->count();
        $totalSeatsSold = 0;
        $grossTicketSales = '0.00';
        $onlinePlatformSales = '0.00';
        $ldrCommissionIncome = '0.00';
        $offlineLdrCommission = '0.00';
        $onlineLdrCommission = '0.00';
        $agentCommissionTotal = '0.00';
        $onlinePlatformCommissionTotal = '0.00';
        $otherOfficeShareTotal = '0.00';

        foreach ($bookings as $booking) {
            $totalSeatsSold += (int) $booking->number_of_seats;
            $grossTicketSales = MonetaryCalculator::add($grossTicketSales, $booking->total_fare);
            $ldrCommissionIncome = MonetaryCalculator::add($ldrCommissionIncome, $booking->ldr_commission_amount);
            $agentCommissionTotal = MonetaryCalculator::add($agentCommissionTotal, $booking->agent_commission_amount);
            $onlinePlatformCommissionTotal = MonetaryCalculator::add($onlinePlatformCommissionTotal, $booking->platform_commission_amount);
            $otherOfficeShareTotal = MonetaryCalculator::add($otherOfficeShareTotal, $booking->other_office_share_amount);

            if ($booking->booking_type === BookingType::OnlinePlatform) {
                $onlinePlatformSales = MonetaryCalculator::add($onlinePlatformSales, $booking->total_fare);
                $onlineLdrCommission = MonetaryCalculator::add($onlineLdrCommission, $booking->ldr_commission_amount);
            } else {
                $offlineLdrCommission = MonetaryCalculator::add($offlineLdrCommission, $booking->ldr_commission_amount);
            }
        }

        // Net payment collection grouped by channel & mode (reversal rows negate superseded rows algebraically)
        $paymentQuery = BookingPayment::query();
        if ($fromDate !== null) {
            $paymentQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $paymentQuery->whereDate('payment_date', '<=', $toDate);
        }

        $officeCollection = '0.00';
        $officeCash = '0.00';
        $officeUpi = '0.00';
        $officeBankCollection = '0.00';
        $officeOtherModes = '0.00';
        $directOwnerReceipts = '0.00';

        foreach ($paymentQuery->get(['collection_channel', 'payment_mode', 'amount']) as $payment) {
            if ($payment->collection_channel === BookingCollectionChannel::OfficeAgency) {
                $officeCollection = MonetaryCalculator::add($officeCollection, $payment->amount);

                if ($payment->payment_mode === BookingPaymentMode::Cash) {
                    $officeCash = MonetaryCalculator::add($officeCash, $payment->amount);
                } elseif ($payment->payment_mode === BookingPaymentMode::Upi) {
                    $officeUpi = MonetaryCalculator::add($officeUpi, $payment->amount);
                } elseif ($payment->payment_mode === BookingPaymentMode::BankTransfer) {
                    $officeBankCollection = MonetaryCalculator::add($officeBankCollection, $payment->amount);
                    $officeOtherModes = MonetaryCalculator::add($officeOtherModes, $payment->amount);
                } else {
                    $officeOtherModes = MonetaryCalculator::add($officeOtherModes, $payment->amount);
                }
            } else {
                $directOwnerReceipts = MonetaryCalculator::add($directOwnerReceipts, $payment->amount);
            }
        }

        $totalCustomerReceived = MonetaryCalculator::add($officeCollection, $directOwnerReceipts);

        // Expenses aggregated strictly by expense_date
        $expenseQuery = OfficeExpense::query();
        if ($fromDate !== null) {
            $expenseQuery->whereDate('expense_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $expenseQuery->whereDate('expense_date', '<=', $toDate);
        }

        $officeExpenses = '0.00';
        foreach ($expenseQuery->pluck('amount') as $expenseAmount) {
            $officeExpenses = MonetaryCalculator::add($officeExpenses, $expenseAmount);
        }

        $netOfficeIncome = MonetaryCalculator::sub($ldrCommissionIncome, $officeExpenses);

        // Cumulative open balances across Bus Owners & Other Offices (monetary only; ignores is_settled)
        $pendingOwnerPayable = '0.00';
        foreach (BusOwner::pluck('id') as $ownerId) {
            $summary = $this->ownerLedger->getOwnerSummary((int) $ownerId);
            $pendingOwnerPayable = MonetaryCalculator::add($pendingOwnerPayable, $summary['remaining_payable']);
        }

        $pendingOtherOfficePayable = '0.00';
        foreach (OtherOffice::pluck('id') as $officeId) {
            $summary = $this->otherOfficeLedger->getLedgerSummary((int) $officeId);
            $pendingOtherOfficePayable = MonetaryCalculator::add($pendingOtherOfficePayable, $summary['remaining']);
        }

        $unallocatedCustomerCredits = '0.00';
        foreach (CustomerCredit::where('status', CustomerCreditStatus::Unallocated->value)->pluck('credit_amount') as $creditAmount) {
            $unallocatedCustomerCredits = MonetaryCalculator::add($unallocatedCustomerCredits, $creditAmount);
        }

        return [
            'total_bookings' => $totalBookings,
            'total_seats_sold' => $totalSeatsSold,
            'gross_ticket_sales' => $grossTicketSales,
            'online_platform_sales' => $onlinePlatformSales,
            'ldr_commission_income' => $ldrCommissionIncome,
            'offline_ldr_commission' => $offlineLdrCommission,
            'online_ldr_commission' => $onlineLdrCommission,
            'agent_commission_total' => $agentCommissionTotal,
            'online_platform_commission_total' => $onlinePlatformCommissionTotal,
            'other_office_share_total' => $otherOfficeShareTotal,
            'office_collection' => $officeCollection,
            'office_cash' => $officeCash,
            'office_upi' => $officeUpi,
            'office_bank_collection' => $officeBankCollection,
            'office_other_modes' => $officeOtherModes,
            'direct_owner_receipts' => $directOwnerReceipts,
            'total_customer_received' => $totalCustomerReceived,
            'office_expenses' => $officeExpenses,
            'net_office_income' => $netOfficeIncome,
            'pending_owner_payable' => $pendingOwnerPayable,
            'pending_other_office_payable' => $pendingOtherOfficePayable,
            'unallocated_customer_credits' => $unallocatedCustomerCredits,
        ];
    }
}
