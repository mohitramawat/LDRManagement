<?php

namespace App\Services;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use App\Models\Booking;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use App\Services\Support\ReferenceNumberGenerator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OtherOfficeLedgerService
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
    ) {}

    /**
     * Strictly monetary Other Office Ledger calculation (DEC-O01).
     * Never integrates with Owner Ledger and never includes is_settled in math.
     *
     * @return array<string, mixed>
     */
    public function getLedgerSummary(int $otherOfficeId, ?string $fromDate = null, ?string $toDate = null): array
    {
        $office = OtherOffice::findOrFail($otherOfficeId);

        $bookingsQuery = Booking::query()
            ->onlyOtherOffice()
            ->where('other_office_id', $office->id);

        if ($fromDate !== null) {
            $bookingsQuery->whereDate('travel_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $bookingsQuery->whereDate('travel_date', '<=', $toDate);
        }

        $payable = '0.00';
        foreach ($bookingsQuery->pluck('other_office_share_amount') as $share) {
            $payable = MonetaryCalculator::add($payable, $share);
        }

        $paymentsQuery = OtherOfficePayment::query()->where('other_office_id', $office->id);
        if ($fromDate !== null) {
            $paymentsQuery->whereDate('payment_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $paymentsQuery->whereDate('payment_date', '<=', $toDate);
        }

        $paid = '0.00';
        foreach ($paymentsQuery->pluck('amount') as $amount) {
            $paid = MonetaryCalculator::add($paid, $amount);
        }

        $remaining = MonetaryCalculator::maxZero(MonetaryCalculator::sub($payable, $paid));
        $credit = MonetaryCalculator::maxZero(MonetaryCalculator::sub($paid, $payable));

        return [
            'other_office_id' => $office->id,
            'office_name' => $office->office_name,
            'payable' => $payable,
            'paid' => $paid,
            'remaining' => $remaining,
            'credit' => $credit,
            'is_settled' => (bool) $office->is_settled, // Manual indicator only
        ];
    }

    /**
     * Record an office-level Other Office partial or full settlement payment (survives booking deletions).
     */
    public function recordPayment(int $otherOfficeId, array $data, User $actor): OtherOfficePayment
    {
        return DB::transaction(function () use ($otherOfficeId, $data, $actor): OtherOfficePayment {
            $office = OtherOffice::query()->lockForUpdate()->findOrFail($otherOfficeId);

            $amount = MonetaryCalculator::normalize($data['amount'] ?? '0');
            if (! MonetaryCalculator::isPositive($amount)) {
                throw new InvalidArgumentException('Other Office payment amount must be greater than zero.');
            }

            $mode = $this->normalizePaymentMode($data['payment_mode'] ?? null);
            $upiProvider = $this->normalizeUpiProvider($mode, $data['upi_provider'] ?? null);
            $paymentDate = $this->normalizeDate($data['payment_date'] ?? now()->format('Y-m-d'));

            return OtherOfficePayment::create([
                'payment_reference' => $this->references->otherOfficePaymentReference(),
                'other_office_id' => $office->id,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'payment_mode' => $mode,
                'upi_provider' => $upiProvider,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'other_office_name_snapshot' => $office->office_name,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);
        });
    }

    /**
     * Toggle manual settlement indicator without altering monetary calculations.
     */
    public function toggleSettled(int $otherOfficeId, bool $isSettled): OtherOffice
    {
        return DB::transaction(function () use ($otherOfficeId, $isSettled): OtherOffice {
            $office = OtherOffice::query()->lockForUpdate()->findOrFail($otherOfficeId);
            $office->update([
                'is_settled' => $isSettled,
                'settled_at' => $isSettled ? now() : null,
            ]);

            return $office->fresh();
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

        throw new InvalidArgumentException('Invalid payment mode.');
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
