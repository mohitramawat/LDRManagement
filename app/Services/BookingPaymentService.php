<?php

namespace App\Services;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentEntryType;
use App\Enums\BookingPaymentMode;
use App\Enums\CustomerCreditStatus;
use App\Enums\UpiProvider;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CustomerCredit;
use App\Models\OwnerVoucherBooking;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use App\Services\Support\ReferenceNumberGenerator;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingPaymentService
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
    ) {}

    /**
     * Record a booking installment payment (1 payment = 1 booking) with DEC-P05 excess credit handling.
     *
     * @return array{payment: ?BookingPayment, credit: ?CustomerCredit}
     */
    public function recordPayment(
        int $bookingId,
        array $data,
        User $actor,
        bool $confirmExcessCredit = false
    ): array {
        return DB::transaction(function () use ($bookingId, $data, $actor, $confirmExcessCredit): array {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            $enteredAmount = MonetaryCalculator::normalize($data['amount'] ?? '0');
            if (! MonetaryCalculator::isPositive($enteredAmount)) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            $mode = $this->normalizePaymentMode($data['payment_mode'] ?? null);
            $upiProvider = $this->normalizeUpiProvider($mode, $data['upi_provider'] ?? null);
            $channel = $this->normalizeChannel($data['collection_channel'] ?? null);
            $paymentDate = $this->normalizeDate($data['payment_date'] ?? now()->format('Y-m-d'), 'Payment date');

            $received = $this->sumNetCollected($booking->id);
            $remaining = MonetaryCalculator::maxZero(MonetaryCalculator::sub($booking->total_fare, $received));

            $payment = null;
            $credit = null;

            if (MonetaryCalculator::cmp($enteredAmount, $remaining) > 0) {
                if (! $confirmExcessCredit || ! $actor->hasRole('Admin')) {
                    $excessPreview = MonetaryCalculator::sub($enteredAmount, $remaining);
                    throw new DomainException("Entered payment exceeds Remaining Outstanding by ₹{$excessPreview}. Explicit Admin confirmation is required to record unallocated Customer Credit.");
                }

                $allocatedAmount = $remaining;
                $excessAmount = MonetaryCalculator::sub($enteredAmount, $allocatedAmount);

                if (MonetaryCalculator::isPositive($allocatedAmount)) {
                    $payment = BookingPayment::create([
                        'payment_reference' => $this->references->bookingPaymentReference(),
                        'booking_id' => $booking->id,
                        'entry_type' => BookingPaymentEntryType::Payment,
                        'payment_date' => $paymentDate,
                        'amount' => $allocatedAmount,
                        'payment_mode' => $mode,
                        'upi_provider' => $upiProvider,
                        'collection_channel' => $channel,
                        'transaction_reference' => $data['transaction_reference'] ?? null,
                        'notes' => $data['notes'] ?? null,
                        'recorded_by' => $actor->id,
                    ]);
                }

                $credit = CustomerCredit::create([
                    'credit_reference' => $this->references->customerCreditReference(),
                    'source_booking_id' => $booking->id,
                    'source_booking_reference_snapshot' => $booking->booking_reference,
                    'customer_name' => $booking->customer_name,
                    'customer_mobile' => $booking->customer_mobile,
                    'credit_date' => $paymentDate,
                    'credit_amount' => $excessAmount,
                    'payment_mode' => $mode,
                    'upi_provider' => $upiProvider,
                    'collection_channel' => $channel,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'status' => CustomerCreditStatus::Unallocated,
                    'admin_confirmed_by' => $actor->id,
                    'admin_confirmed_at' => now(),
                    'notes' => $data['notes'] ?? null,
                ]);
            } else {
                $payment = BookingPayment::create([
                    'payment_reference' => $this->references->bookingPaymentReference(),
                    'booking_id' => $booking->id,
                    'entry_type' => BookingPaymentEntryType::Payment,
                    'payment_date' => $paymentDate,
                    'amount' => $enteredAmount,
                    'payment_mode' => $mode,
                    'upi_provider' => $upiProvider,
                    'collection_channel' => $channel,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'recorded_by' => $actor->id,
                ]);
            }

            return [
                'payment' => $payment,
                'credit' => $credit,
            ];
        });
    }

    /**
     * Direct payment edit allowed ONLY before voucher finalization (DEC-P02, DEC-P03).
     */
    public function updateDirect(int $paymentId, array $data, User $actor): BookingPayment
    {
        $this->assertAdmin($actor, 'Only Admin can edit booking payments.');

        return DB::transaction(function () use ($paymentId, $data, $actor): BookingPayment {
            $payment = BookingPayment::query()->lockForUpdate()->findOrFail($paymentId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

            $this->assertNoFinalizedVoucherLock($booking->id, 'edit payment directly');

            if ($payment->entry_type !== BookingPaymentEntryType::Payment) {
                throw new DomainException('Direct editing is only allowed on original payment entries; reversal/replacement rows cannot be overwritten.');
            }

            if (BookingPayment::where('reversed_payment_id', $payment->id)->exists()) {
                throw new DomainException('Cannot directly edit a payment that has already been reversed.');
            }

            $newAmount = MonetaryCalculator::normalize($data['amount'] ?? $payment->amount);
            if (! MonetaryCalculator::isPositive($newAmount)) {
                throw new InvalidArgumentException('Edited payment amount must be greater than zero.');
            }

            $otherReceipts = $this->sumNetCollected($booking->id, $payment->id);
            $maxAllowed = MonetaryCalculator::maxZero(MonetaryCalculator::sub($booking->total_fare, $otherReceipts));
            if (MonetaryCalculator::cmp($newAmount, $maxAllowed) > 0) {
                throw new DomainException('Edited payment amount cannot exceed Booking Remaining Outstanding.');
            }

            $mode = array_key_exists('payment_mode', $data)
                ? $this->normalizePaymentMode($data['payment_mode'])
                : $payment->payment_mode;
            $upiProvider = $this->normalizeUpiProvider(
                $mode,
                array_key_exists('upi_provider', $data) ? $data['upi_provider'] : $payment->upi_provider
            );
            $channel = array_key_exists('collection_channel', $data)
                ? $this->normalizeChannel($data['collection_channel'])
                : $payment->collection_channel;
            $paymentDate = array_key_exists('payment_date', $data)
                ? $this->normalizeDate($data['payment_date'], 'Payment date')
                : $payment->payment_date->format('Y-m-d');

            $payment->update([
                'payment_date' => $paymentDate,
                'amount' => $newAmount,
                'payment_mode' => $mode,
                'upi_provider' => $upiProvider,
                'collection_channel' => $channel,
                'transaction_reference' => array_key_exists('transaction_reference', $data) ? $data['transaction_reference'] : $payment->transaction_reference,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $payment->notes,
                'updated_by' => $actor->id,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Post-finalization contra reversal + 1:1 replacement chain following PDR-09 & DEC-P06.
     *
     * @return array{reversal: BookingPayment, replacement: BookingPayment}
     */
    public function reverseAndReplace(int $supersededPaymentId, array $data, User $actor): array
    {
        $this->assertAdmin($actor, 'Only Admin can reverse and replace booking payments.');

        $correctionReason = trim((string) ($data['correction_reason'] ?? ''));
        if ($correctionReason === '') {
            throw new InvalidArgumentException('Correction reason is mandatory for payment reversal and replacement.');
        }

        $newAmount = MonetaryCalculator::normalize($data['new_amount'] ?? ($data['amount'] ?? '0'));
        if (! MonetaryCalculator::isPositive($newAmount)) {
            throw new InvalidArgumentException('Replacement payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($supersededPaymentId, $data, $actor, $correctionReason, $newAmount): array {
            $superseded = BookingPayment::query()->lockForUpdate()->findOrFail($supersededPaymentId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($superseded->booking_id);

            $this->assertNoFinalizedVoucherLock($booking->id, 'reverse and replace payment');

            if (! in_array($superseded->entry_type, [BookingPaymentEntryType::Payment, BookingPaymentEntryType::Replacement], true)) {
                throw new DomainException('Only an active original payment or replacement entry can be reversed.');
            }

            if (BookingPayment::where('reversed_payment_id', $superseded->id)->lockForUpdate()->exists()) {
                throw new DomainException('This payment entry has already been reversed.');
            }

            if ($superseded->entry_type === BookingPaymentEntryType::Payment) {
                $root = $superseded;
            } else {
                if ($superseded->root_payment_id === null) {
                    throw new DomainException('Replacement entry is missing its root payment reference.');
                }

                $root = BookingPayment::query()->lockForUpdate()->findOrFail($superseded->root_payment_id);
                if ($root->entry_type !== BookingPaymentEntryType::Payment || (int) $root->booking_id !== (int) $superseded->booking_id) {
                    throw new DomainException('Invalid root payment chain: root row must be an entry_type=payment on the same booking.');
                }
            }

            // Ensure net receipts after replacement do not create unconfirmed negative outstanding
            $currentNet = $this->sumNetCollected($booking->id);
            $netWithoutSuperseded = MonetaryCalculator::sub($currentNet, $superseded->amount);
            $projectedNet = MonetaryCalculator::add($netWithoutSuperseded, $newAmount);
            if (MonetaryCalculator::cmp($projectedNet, $booking->total_fare) > 0) {
                throw new DomainException('Replacement amount would cause net collections to exceed Total Booking Fare.');
            }

            $replacementMode = $this->normalizePaymentMode($data['payment_mode'] ?? $superseded->payment_mode);
            $replacementUpi = $this->normalizeUpiProvider($replacementMode, $data['upi_provider'] ?? ($replacementMode === $superseded->payment_mode ? $superseded->upi_provider : null));
            $replacementChannel = $this->normalizeChannel($data['collection_channel'] ?? $superseded->collection_channel);
            $correctionDate = $this->normalizeDate($data['payment_date'] ?? now()->format('Y-m-d'), 'Correction date');

            // Contra reversal matches superseded amount negated and superseded collection_channel
            $reversal = BookingPayment::create([
                'payment_reference' => $this->references->bookingPaymentReference(),
                'booking_id' => $booking->id,
                'entry_type' => BookingPaymentEntryType::Reversal,
                'reversed_payment_id' => $superseded->id,
                'replacement_for_reversal_id' => null,
                'root_payment_id' => $root->id,
                'original_payment_reference_snapshot' => $root->payment_reference,
                'payment_date' => $correctionDate,
                'amount' => MonetaryCalculator::negate($superseded->amount),
                'payment_mode' => $superseded->payment_mode,
                'upi_provider' => $superseded->upi_provider,
                'collection_channel' => $superseded->collection_channel,
                'transaction_reference' => $superseded->transaction_reference,
                'correction_reason' => $correctionReason,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            // Paired 1:1 replacement entry on same booking & same root
            $replacement = BookingPayment::create([
                'payment_reference' => $this->references->bookingPaymentReference(),
                'booking_id' => $booking->id,
                'entry_type' => BookingPaymentEntryType::Replacement,
                'reversed_payment_id' => null,
                'replacement_for_reversal_id' => $reversal->id,
                'root_payment_id' => $root->id,
                'original_payment_reference_snapshot' => $root->payment_reference,
                'payment_date' => $correctionDate,
                'amount' => $newAmount,
                'payment_mode' => $replacementMode,
                'upi_provider' => $replacementUpi,
                'collection_channel' => $replacementChannel,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'correction_reason' => $correctionReason,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            return [
                'reversal' => $reversal,
                'replacement' => $replacement,
            ];
        });
    }

    public function resolveCustomerCredit(int $creditId, User $admin, ?string $notes = null): CustomerCredit
    {
        $this->assertAdmin($admin, 'Only Admin can resolve customer credits.');

        return DB::transaction(function () use ($creditId, $notes): CustomerCredit {
            $credit = CustomerCredit::query()->lockForUpdate()->findOrFail($creditId);
            $credit->update([
                'status' => CustomerCreditStatus::Resolved,
                'notes' => $notes ?? $credit->notes,
            ]);

            return $credit->fresh();
        });
    }

    /**
     * Exact monetary payment summary for a single booking.
     *
     * @return array<string, string>
     */
    public function getBookingPaymentSummary(int $bookingId): array
    {
        $booking = Booking::findOrFail($bookingId);
        $payments = BookingPayment::where('booking_id', $bookingId)->get(['collection_channel', 'amount']);

        $officeCollection = '0.00';
        $directOwnerReceipts = '0.00';

        foreach ($payments as $payment) {
            if ($payment->collection_channel === BookingCollectionChannel::OfficeAgency) {
                $officeCollection = MonetaryCalculator::add($officeCollection, $payment->amount);
            } else {
                $directOwnerReceipts = MonetaryCalculator::add($directOwnerReceipts, $payment->amount);
            }
        }

        $totalReceived = MonetaryCalculator::add($officeCollection, $directOwnerReceipts);
        $remaining = MonetaryCalculator::maxZero(MonetaryCalculator::sub($booking->total_fare, $totalReceived));

        $unallocatedCredits = '0.00';
        foreach (CustomerCredit::where('source_booking_id', $bookingId)->where('status', CustomerCreditStatus::Unallocated->value)->pluck('credit_amount') as $creditAmount) {
            $unallocatedCredits = MonetaryCalculator::add($unallocatedCredits, $creditAmount);
        }

        return [
            'total_fare' => (string) $booking->total_fare,
            'office_collection' => $officeCollection,
            'direct_owner_receipts' => $directOwnerReceipts,
            'total_received' => $totalReceived,
            'remaining_outstanding' => $remaining,
            'unallocated_credits' => $unallocatedCredits,
        ];
    }

    private function sumNetCollected(int $bookingId, ?int $excludePaymentId = null): string
    {
        $query = BookingPayment::where('booking_id', $bookingId);
        if ($excludePaymentId !== null) {
            $query->where('id', '!=', $excludePaymentId);
        }

        $sum = '0.00';
        foreach ($query->pluck('amount') as $amount) {
            $sum = MonetaryCalculator::add($sum, $amount);
        }

        return $sum;
    }

    private function assertNoFinalizedVoucherLock(int $bookingId, string $operation): void
    {
        $finalizedVoucher = OwnerVoucherBooking::query()
            ->join('owner_vouchers', 'owner_vouchers.id', '=', 'owner_voucher_bookings.owner_voucher_id')
            ->where('owner_voucher_bookings.booking_id', $bookingId)
            ->where('owner_vouchers.workflow_status', 'finalized')
            ->lockForUpdate()
            ->select('owner_vouchers.voucher_number')
            ->first();

        if ($finalizedVoucher !== null) {
            throw new DomainException("Cannot {$operation}: Booking belongs to Finalized Voucher [{$finalizedVoucher->voucher_number}]. Reopen the voucher first.");
        }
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

        throw new InvalidArgumentException('Invalid payment mode.');
    }

    private function normalizeUpiProvider(BookingPaymentMode $mode, UpiProvider|string|null $provider): ?UpiProvider
    {
        if ($provider === null || $provider === '') {
            return null;
        }

        if ($mode !== BookingPaymentMode::Upi) {
            throw new InvalidArgumentException('UPI provider is only allowed when payment mode is UPI.');
        }

        if ($provider instanceof UpiProvider) {
            return $provider;
        }

        $resolved = UpiProvider::tryFrom(trim((string) $provider));
        if ($resolved === null) {
            throw new InvalidArgumentException('Invalid UPI provider.');
        }

        return $resolved;
    }

    private function normalizeChannel(BookingCollectionChannel|string|null $channel): BookingCollectionChannel
    {
        if ($channel instanceof BookingCollectionChannel) {
            return $channel;
        }

        if (is_string($channel)) {
            $resolved = BookingCollectionChannel::tryFrom(trim($channel));
            if ($resolved !== null) {
                return $resolved;
            }
        }

        throw new InvalidArgumentException('Invalid payment collection channel.');
    }

    private function normalizeDate(mixed $date, string $label): string
    {
        $value = trim((string) $date);
        if ($value === '' || strtotime($value) === false) {
            throw new InvalidArgumentException("{$label} must be a valid calendar date.");
        }

        return date('Y-m-d', strtotime($value));
    }

    private function assertAdmin(User $actor, string $message): void
    {
        if (! $actor->hasRole('Admin')) {
            throw new DomainException($message);
        }
    }
}
