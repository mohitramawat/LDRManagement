<?php

namespace App\Services;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Models\Booking;
use App\Models\BookingDeletionLog;
use App\Models\BookingPayment;
use App\Models\BookingSeat;
use App\Models\Bus;
use App\Models\City;
use App\Models\OtherOffice;
use App\Models\OwnerVoucherBooking;
use App\Models\Route;
use App\Models\TravelAgent;
use App\Models\User;
use App\Services\Support\MonetaryCalculator;
use App\Services\Support\ReferenceNumberGenerator;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
        private readonly BookingPaymentService $payments,
        private readonly OwnerVoucherService $vouchers,
    ) {}

    /**
     * Create a new booking, its seats, and any initial inline payments atomically inside a DB transaction.
     */
    public function create(array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($data, $actor): Booking {
            $bookingType = $this->normalizeBookingType($data['booking_type'] ?? null);
            $travelDate = $this->normalizeDate($data['travel_date'] ?? null, 'Travel date');
            $bus = $this->resolveBusForBookingType($data['bus_id'] ?? null, $bookingType);
            $route = $this->resolveRouteForBooking($data, $bookingType);

            $customerName = trim((string) ($data['customer_name'] ?? ''));
            $customerMobile = trim((string) ($data['customer_mobile'] ?? ''));
            if ($customerName === '' || $customerMobile === '') {
                throw new InvalidArgumentException('Customer name and mobile number are mandatory.');
            }

            $farePerSeat = MonetaryCalculator::normalize($data['fare_per_seat'] ?? '0');
            if (! MonetaryCalculator::isPositive($farePerSeat)) {
                throw new InvalidArgumentException('Fare per seat must be greater than zero.');
            }

            $numberOfSeats = (int) ($data['number_of_seats'] ?? 0);
            if ($numberOfSeats < 1) {
                throw new InvalidArgumentException('Number of seats must be at least 1.');
            }

            $parties = $this->resolvePartiesAndSplits($bookingType, $bus, $data, $numberOfSeats, $farePerSeat);

            [$numberOfSeats, $seats, $seatsSummary] = $this->resolveSeatsForBooking(
                numberOfSeatsInput: $data['number_of_seats'] ?? null,
                seatNumbersInput: $data['seat_numbers'] ?? null,
                busId: $bus?->id,
                otherOfficeId: $parties['other_office_id'],
                travelDate: $travelDate,
                routeId: $route->id,
                seatType: $data['seat_type'] ?? null,
                passengerCount: isset($data['passenger_count']) ? (int) $data['passenger_count'] : null,
                farePerSeat: $farePerSeat,
            );

            $this->assertNoSeatConflicts(
                busId: $bus?->id,
                otherOfficeId: $parties['other_office_id'],
                travelDate: $travelDate,
                routeId: $route->id,
                seats: $seats,
            );

            try {
                $booking = Booking::create([
                    'booking_reference' => $this->references->bookingReference(),
                    'booking_type' => $bookingType,
                    'travel_date' => $travelDate,
                    'bus_id' => $bus?->id,
                    'route_id' => $route->id,
                    'owner_id' => $parties['owner_id'],
                    'travel_agent_id' => $parties['travel_agent_id'],
                    'other_office_id' => $parties['other_office_id'],
                    'customer_name' => $customerName,
                    'customer_mobile' => $customerMobile,
                    'number_of_seats' => $numberOfSeats,
                    'seat_numbers_summary' => $seatsSummary,
                    'fare_per_seat' => $farePerSeat,
                    'total_fare' => $parties['total_fare'],
                    'bus_number_snapshot' => $bus?->bus_number,
                    'owner_name_snapshot' => $parties['owner_name_snapshot'],
                    'route_name_snapshot' => $route->route_name,
                    'agent_name_snapshot' => $parties['agent_name_snapshot'],
                    'other_office_name_snapshot' => $parties['other_office_name_snapshot'],
                    'online_platform_name' => $parties['online_platform_name'] ?? null,
                    'ldr_commission_rate' => $parties['ldr_commission_rate'],
                    'ldr_commission_amount' => $parties['ldr_commission_amount'],
                    'agent_commission_rate' => $parties['agent_commission_rate'],
                    'agent_commission_amount' => $parties['agent_commission_amount'],
                    'platform_commission_rate' => $parties['platform_commission_rate'] ?? '0.00',
                    'platform_commission_amount' => $parties['platform_commission_amount'] ?? '0.00',
                    'other_office_share_rate' => $parties['other_office_share_rate'],
                    'other_office_share_amount' => $parties['other_office_share_amount'],
                    'owner_payable_before_supplies' => $parties['owner_payable_before_supplies'],
                    'created_by' => $actor->id,
                ]);

                $now = now();
                $storedTravelDate = $booking->fromDateTime($booking->travel_date);
                $seatRows = array_map(fn (string $seat): array => [
                    'booking_id' => $booking->id,
                    'bus_id' => $bus?->id,
                    'travel_date' => $storedTravelDate,
                    'route_id' => $route->id,
                    'seat_number' => $seat,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $seats);

                BookingSeat::insert($seatRows);
            } catch (QueryException $exception) {
                $message = $exception->getMessage();
                if ((string) $exception->getCode() === '23000' && (str_contains($message, 'uq_booking_seats_slot') || str_contains($message, 'UNIQUE constraint failed'))) {
                    throw new DomainException('Seat conflict detected for Bus + Travel Date + Route + Seat Number.', 0, $exception);
                }

                throw $exception;
            }

            $this->applyInitialBookingPayments($booking, $data, $actor);

            return $booking->load(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats', 'payments']);
        });
    }

    /**
     * Admin-only update of a booking not locked by a finalized Owner Voucher.
     */
    public function update(int $bookingId, array $data, User $actor): Booking
    {
        $this->assertAdmin($actor, 'Only Admin can edit bookings.');

        return DB::transaction(function () use ($bookingId, $data, $actor): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            $this->assertNoFinalizedVoucherLock($booking->id, 'edit booking');

            $bookingType = array_key_exists('booking_type', $data)
                ? $this->normalizeBookingType($data['booking_type'])
                : $booking->booking_type;
            $travelDate = array_key_exists('travel_date', $data)
                ? $this->normalizeDate($data['travel_date'], 'Travel date')
                : $booking->travel_date->format('Y-m-d');

            if ($bookingType === BookingType::OtherOffice) {
                $bus = $this->resolveBusForBookingType($data['bus_id'] ?? null, $bookingType);
            } else {
                $bus = array_key_exists('bus_id', $data)
                    ? $this->resolveActiveBus($data['bus_id'])
                    : ($booking->bus_id !== null ? Bus::with('owner')->findOrFail($booking->bus_id) : $this->resolveActiveBus(null));
            }

            $hasLocationPayload = isset($data['from_city_id']) || isset($data['to_city_id']) || isset($data['origin_city']) || isset($data['destination_city']) || isset($data['route_id']);
            $route = $hasLocationPayload
                ? $this->resolveRouteForBooking($data, $bookingType)
                : Route::findOrFail($booking->route_id);

            $customerName = trim((string) ($data['customer_name'] ?? $booking->customer_name));
            $customerMobile = trim((string) ($data['customer_mobile'] ?? $booking->customer_mobile));
            if ($customerName === '' || $customerMobile === '') {
                throw new InvalidArgumentException('Customer name and mobile number are mandatory.');
            }

            $existingSeats = $booking->seats()->orderBy('id')->pluck('seat_number')->all();
            $requestedCount = (int) ($data['number_of_seats'] ?? $booking->number_of_seats);
            if ($requestedCount < 1) {
                throw new InvalidArgumentException('Number of seats must be at least 1.');
            }
            $farePerSeat = MonetaryCalculator::normalize($data['fare_per_seat'] ?? $booking->fare_per_seat);
            if (! MonetaryCalculator::isPositive($farePerSeat)) {
                throw new InvalidArgumentException('Fare per seat must be greater than zero.');
            }

            $parties = $this->resolvePartiesAndSplits($bookingType, $bus, [
                'travel_agent_id' => $data['travel_agent_id'] ?? $booking->travel_agent_id,
                'other_office_id' => $data['other_office_id'] ?? $booking->other_office_id,
                'online_platform_name' => $data['online_platform_name'] ?? $booking->online_platform_name,
                'seat_type' => $data['seat_type'] ?? 'sleeper',
                'passenger_count' => $data['passenger_count'] ?? null,
                'agent_commission_amount' => array_key_exists('agent_commission_amount', $data)
                    ? $data['agent_commission_amount']
                    : null,
            ], $requestedCount, $farePerSeat);

            $seatInputForUpdate = array_key_exists('seat_numbers', $data)
                ? $data['seat_numbers']
                : (($data['seat_type'] ?? null) === 'sitting' ? null : ($requestedCount === count($existingSeats) ? $existingSeats : null));

            [$numberOfSeats, $seats, $seatsSummary] = $this->resolveSeatsForBooking(
                numberOfSeatsInput: $requestedCount,
                seatNumbersInput: $seatInputForUpdate,
                busId: $bus?->id,
                otherOfficeId: $parties['other_office_id'],
                travelDate: $travelDate,
                routeId: $route->id,
                excludeBookingId: $booking->id,
                seatType: $data['seat_type'] ?? null,
                passengerCount: isset($data['passenger_count']) ? (int) $data['passenger_count'] : null,
                farePerSeat: $farePerSeat,
            );

            $this->assertNoSeatConflicts(
                busId: $bus?->id,
                otherOfficeId: $parties['other_office_id'],
                travelDate: $travelDate,
                routeId: $route->id,
                seats: $seats,
                excludeBookingId: $booking->id,
            );

            // Clear seats first so parent updates and seat replacements stay consistent
            BookingSeat::where('booking_id', $booking->id)->delete();

            $booking->update([
                'booking_type' => $bookingType,
                'travel_date' => $travelDate,
                'bus_id' => $bus?->id,
                'route_id' => $route->id,
                'owner_id' => $parties['owner_id'],
                'travel_agent_id' => $parties['travel_agent_id'],
                'other_office_id' => $parties['other_office_id'],
                'customer_name' => $customerName,
                'customer_mobile' => $customerMobile,
                'number_of_seats' => $numberOfSeats,
                'seat_numbers_summary' => $seatsSummary,
                'fare_per_seat' => $farePerSeat,
                'total_fare' => $parties['total_fare'],
                'bus_number_snapshot' => $bus?->bus_number,
                'owner_name_snapshot' => $parties['owner_name_snapshot'],
                'route_name_snapshot' => $route->route_name,
                'agent_name_snapshot' => $parties['agent_name_snapshot'],
                'other_office_name_snapshot' => $parties['other_office_name_snapshot'],
                'online_platform_name' => $parties['online_platform_name'] ?? null,
                'ldr_commission_rate' => $parties['ldr_commission_rate'],
                'ldr_commission_amount' => $parties['ldr_commission_amount'],
                'agent_commission_rate' => $parties['agent_commission_rate'],
                'agent_commission_amount' => $parties['agent_commission_amount'],
                'platform_commission_rate' => $parties['platform_commission_rate'] ?? '0.00',
                'platform_commission_amount' => $parties['platform_commission_amount'] ?? '0.00',
                'other_office_share_rate' => $parties['other_office_share_rate'],
                'other_office_share_amount' => $parties['other_office_share_amount'],
                'owner_payable_before_supplies' => $parties['owner_payable_before_supplies'],
                'updated_by' => $actor->id,
            ]);

            $now = now();
            $storedTravelDate = $booking->fromDateTime($booking->travel_date);
            BookingSeat::insert(array_map(fn (string $seat): array => [
                'booking_id' => $booking->id,
                'bus_id' => $bus?->id,
                'travel_date' => $storedTravelDate,
                'route_id' => $route->id,
                'seat_number' => $seat,
                'created_at' => $now,
                'updated_at' => $now,
            ], $seats));

            // Keep linked draft/reopened voucher line snapshots synced if applicable
            if ($bookingType === BookingType::OtherOffice) {
                OwnerVoucherBooking::where('booking_id', $booking->id)->delete();
            } else {
                OwnerVoucherBooking::where('booking_id', $booking->id)->update([
                    'booking_type_snapshot' => $bookingType->value,
                    'online_platform_name_snapshot' => $parties['online_platform_name'] ?? null,
                    'travel_date_snapshot' => $travelDate,
                    'route_id_snapshot' => $route->id,
                    'route_name_snapshot' => $route->route_name,
                    'number_of_seats_snapshot' => $numberOfSeats,
                    'gross_fare_snapshot' => $parties['total_fare'],
                    'ldr_commission_snapshot' => $parties['ldr_commission_amount'],
                    'agent_commission_snapshot' => $parties['agent_commission_amount'],
                    'platform_commission_snapshot' => $parties['platform_commission_amount'] ?? '0.00',
                    'net_owner_payable_snapshot' => $parties['owner_payable_before_supplies'],
                ]);
            }

            return $booking->fresh(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats', 'payments']);
        });
    }

    /**
     * Admin-only permanent booking cancellation & deletion.
     * Removes booking, seats, payments, and any linked voucher entries directly inside one transaction
     * and recalculates affected Owner Vouchers automatically.
     */
    public function permanentDelete(int $bookingId, User $actor): BookingDeletionLog
    {
        $this->assertAdmin($actor, 'Only Admin can permanently delete bookings.');

        return DB::transaction(function () use ($bookingId, $actor): BookingDeletionLog {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            $affectedVoucherIds = OwnerVoucherBooking::where('booking_id', $booking->id)
                ->pluck('owner_voucher_id')
                ->all();

            OwnerVoucherBooking::where('booking_id', $booking->id)->delete();

            // Reverse topological order (newest id first) guarantees child leaves delete before older self-FK targets across multi-step chains
            $paymentIds = BookingPayment::where('booking_id', $booking->id)
                ->orderByDesc('id')
                ->pluck('id');

            foreach ($paymentIds as $paymentId) {
                BookingPayment::where('id', $paymentId)->delete();
            }

            // Explicit child cleanup covers Other Office rows where bus_id is NULL
            BookingSeat::where('booking_id', $booking->id)->delete();

            $bookingReference = $booking->booking_reference;

            $booking->delete();

            if ($affectedVoucherIds !== []) {
                $this->vouchers->refreshVouchersAfterBookingDeletion($affectedVoucherIds);
            }

            return BookingDeletionLog::create([
                'booking_reference' => $bookingReference,
                'deleted_by' => $actor->id,
                'deleted_at' => now(),
            ]);
        });
    }

    /**
     * List already booked seat numbers for a specific Bus (or Other Office when bus_id is null) + Travel Date + Route.
     *
     * @return array<int, string>
     */
    public function getOccupiedSeats(?int $busId, string $travelDate, int $routeId, ?int $otherOfficeId = null): array
    {
        $normalizedDate = $this->normalizeDate($travelDate, 'Travel date');

        if ($busId !== null) {
            return BookingSeat::query()
                ->where('bus_id', $busId)
                ->whereDate('travel_date', $normalizedDate)
                ->where('route_id', $routeId)
                ->orderBy('seat_number')
                ->pluck('seat_number')
                ->all();
        }

        if ($otherOfficeId !== null) {
            return BookingSeat::query()
                ->join('bookings', 'bookings.id', '=', 'booking_seats.booking_id')
                ->whereNull('booking_seats.bus_id')
                ->where('bookings.other_office_id', $otherOfficeId)
                ->whereDate('booking_seats.travel_date', $normalizedDate)
                ->where('booking_seats.route_id', $routeId)
                ->orderBy('booking_seats.seat_number')
                ->pluck('booking_seats.seat_number')
                ->all();
        }

        return [];
    }

    private function applyInitialBookingPayments(Booking $booking, array $data, User $actor): void
    {
        $paymentDate = $this->normalizeDate($data['payment_date'] ?? now()->format('Y-m-d'), 'Payment date');

        // Online platform tickets are always prepaid and auto-recorded into Office Bank Collection
        if ($booking->booking_type === BookingType::OnlinePlatform) {
            $platform = trim((string) ($booking->online_platform_name ?: 'Online Platform'));
            $ref = trim((string) ($data['online_booking_reference'] ?? $data['transaction_reference'] ?? ''));
            if ($ref === '') {
                $ref = 'ONLINE-'.strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '', $platform));
            }

            $this->payments->recordPayment($booking->id, [
                'amount' => $booking->total_fare,
                'payment_date' => $paymentDate,
                'payment_mode' => BookingPaymentMode::BankTransfer->value,
                'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
                'transaction_reference' => $ref,
                'notes' => $data['payment_notes'] ?? "Prepaid online booking via {$platform} (auto-recorded into Office Bank Collection)",
            ], $actor);

            return;
        }

        $option = trim((string) ($data['payment_option'] ?? 'none'));
        if ($option === '' || $option === 'none') {
            return;
        }

        if ($option === 'cash') {
            $this->payments->recordPayment($booking->id, [
                'amount' => $booking->total_fare,
                'payment_date' => $paymentDate,
                'payment_mode' => BookingPaymentMode::Cash->value,
                'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
                'notes' => $data['payment_notes'] ?? null,
            ], $actor);

            return;
        }

        if ($option === 'online') {
            $mode = trim((string) ($data['online_payment_mode'] ?? BookingPaymentMode::Upi->value));
            $this->payments->recordPayment($booking->id, [
                'amount' => $booking->total_fare,
                'payment_date' => $paymentDate,
                'payment_mode' => $mode,
                'upi_provider' => $mode === BookingPaymentMode::Upi->value ? ($data['upi_provider'] ?? null) : null,
                'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'notes' => $data['payment_notes'] ?? null,
            ], $actor);

            return;
        }

        if ($option === 'partial') {
            $officePaid = MonetaryCalculator::normalize($data['office_paid_amount'] ?? '0');
            $busPaid = MonetaryCalculator::normalize($data['bus_paid_amount'] ?? '0');

            if (MonetaryCalculator::cmp($officePaid, '0.00') < 0 || MonetaryCalculator::cmp($busPaid, '0.00') < 0) {
                throw new InvalidArgumentException('Partial payment amounts cannot be negative.');
            }

            if (! MonetaryCalculator::isPositive($officePaid) && ! MonetaryCalculator::isPositive($busPaid)) {
                throw new InvalidArgumentException('Partial payment requires an Office amount and/or a Bus amount greater than zero.');
            }

            $combined = MonetaryCalculator::add($officePaid, $busPaid);
            if (MonetaryCalculator::cmp($combined, $booking->total_fare) !== 0) {
                throw new DomainException('Combined Office + Bus/Driver payment must equal Total Booking Fare (zero unpaid due allowed).');
            }

            if (MonetaryCalculator::isPositive($officePaid)) {
                $officeMode = trim((string) ($data['office_payment_mode'] ?? BookingPaymentMode::Cash->value));
                $this->payments->recordPayment($booking->id, [
                    'amount' => $officePaid,
                    'payment_date' => $paymentDate,
                    'payment_mode' => $officeMode,
                    'upi_provider' => $officeMode === BookingPaymentMode::Upi->value ? ($data['upi_provider'] ?? null) : null,
                    'collection_channel' => BookingCollectionChannel::OfficeAgency->value,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'notes' => $data['payment_notes'] ?? null,
                ], $actor);
            }

            if (MonetaryCalculator::isPositive($busPaid)) {
                $busMode = trim((string) ($data['bus_payment_mode'] ?? BookingPaymentMode::Cash->value));
                $this->payments->recordPayment($booking->id, [
                    'amount' => $busPaid,
                    'payment_date' => $paymentDate,
                    'payment_mode' => $busMode,
                    'collection_channel' => BookingCollectionChannel::DirectOwnerDriver->value,
                    'notes' => $data['bus_payment_notes'] ?? 'Bus collection recorded at booking',
                ], $actor);
            }

            return;
        }

        throw new InvalidArgumentException('Invalid initial payment option.');
    }

    private function assertNoSeatConflicts(
        ?int $busId,
        ?int $otherOfficeId,
        string $travelDate,
        int $routeId,
        array $seats,
        ?int $excludeBookingId = null
    ): void {
        $query = BookingSeat::query()
            ->whereDate('booking_seats.travel_date', $travelDate)
            ->where('booking_seats.route_id', $routeId)
            ->whereIn('booking_seats.seat_number', $seats)
            ->lockForUpdate();

        if ($excludeBookingId !== null) {
            $query->where('booking_seats.booking_id', '!=', $excludeBookingId);
        }

        if ($busId !== null) {
            $alreadyBooked = $query->where('booking_seats.bus_id', $busId)->pluck('booking_seats.seat_number')->all();
        } else {
            $alreadyBooked = $query
                ->join('bookings', 'bookings.id', '=', 'booking_seats.booking_id')
                ->whereNull('booking_seats.bus_id')
                ->where('bookings.other_office_id', $otherOfficeId)
                ->pluck('booking_seats.seat_number')
                ->all();
        }

        if ($alreadyBooked !== []) {
            throw new DomainException('Seat(s) already booked for this trip: '.implode(', ', $alreadyBooked));
        }
    }

    private function normalizeBookingType(BookingType|string|null $type): BookingType
    {
        if ($type instanceof BookingType) {
            return $type;
        }

        if (is_string($type)) {
            $resolved = BookingType::tryFrom(trim($type));
            if ($resolved !== null) {
                return $resolved;
            }
        }

        throw new InvalidArgumentException('Invalid booking type.');
    }

    private function normalizeDate(mixed $date, string $label): string
    {
        $value = trim((string) $date);
        if ($value === '' || strtotime($value) === false) {
            throw new InvalidArgumentException("{$label} must be a valid calendar date.");
        }

        return date('Y-m-d', strtotime($value));
    }

    private function resolveBusForBookingType(mixed $busId, BookingType $bookingType): ?Bus
    {
        if ($bookingType === BookingType::OtherOffice) {
            if ($busId !== null && $busId !== '') {
                throw new InvalidArgumentException('Other Office bookings do not use a Bus from Bus Master.');
            }

            return null;
        }

        return $this->resolveActiveBus($busId);
    }

    private function resolveActiveBus(mixed $busId): Bus
    {
        if (! $busId) {
            throw new InvalidArgumentException('Bus selection from Bus Master is mandatory for Direct Office and Agent bookings.');
        }

        $bus = Bus::with('owner')->findOrFail((int) $busId);
        if (! $bus->is_active) {
            throw new DomainException("Selected Bus [{$bus->bus_number}] is inactive.");
        }

        if (! $bus->owner || ! $bus->owner->is_active) {
            throw new DomainException("Bus [{$bus->bus_number}] must belong to an active Bus Owner.");
        }

        return $bus;
    }

    private function resolveRouteForBooking(array $data, BookingType $bookingType): Route
    {
        if ($bookingType === BookingType::OtherOffice) {
            return $this->resolveManualOrMasterRoute($data);
        }

        return $this->resolveActiveRouteFromCityMaster($data);
    }

    private function resolveManualOrMasterRoute(array $data): Route
    {
        if (! empty($data['from_city_id']) && ! empty($data['to_city_id'])) {
            $originName = trim(City::findOrFail((int) $data['from_city_id'])->name);
            $destName = trim(City::findOrFail((int) $data['to_city_id'])->name);
        } elseif (! empty($data['origin_city']) && ! empty($data['destination_city'])) {
            $originName = trim((string) $data['origin_city']);
            $destName = trim((string) $data['destination_city']);
        } elseif (! empty($data['route_id'])) {
            $route = Route::findOrFail((int) $data['route_id']);
            if (! $route->is_active) {
                throw new DomainException("Selected route [{$route->route_name}] is inactive.");
            }

            return $route;
        } else {
            throw new InvalidArgumentException('Manual Origin and Destination are required for Other Office bookings.');
        }

        if ($originName === '' || $destName === '') {
            throw new InvalidArgumentException('Origin and Destination cannot be empty.');
        }

        if (mb_strtolower($originName) === mb_strtolower($destName)) {
            throw new InvalidArgumentException('Origin and Destination must be different.');
        }

        $existingRoute = Route::query()
            ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower($originName)])
            ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower($destName)])
            ->first();

        if ($existingRoute !== null) {
            if (! $existingRoute->is_active) {
                throw new DomainException("Directional route [{$existingRoute->route_name}] is inactive.");
            }

            return $existingRoute;
        }

        return Route::create([
            'route_name' => "{$originName} – {$destName}",
            'origin_city' => $originName,
            'destination_city' => $destName,
            'is_active' => true,
            'is_master_route' => false,
        ]);
    }

    private function resolveActiveRouteFromCityMaster(array $data): Route
    {
        if (! empty($data['from_city_id']) && ! empty($data['to_city_id'])) {
            $fromCity = City::findOrFail((int) $data['from_city_id']);
            $toCity = City::findOrFail((int) $data['to_city_id']);
        } elseif (! empty($data['origin_city']) && ! empty($data['destination_city'])) {
            $fromName = trim((string) $data['origin_city']);
            $toName = trim((string) $data['destination_city']);
            $fromCity = City::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($fromName)])->first();
            $toCity = City::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($toName)])->first();

            if (! $fromCity || ! $toCity) {
                throw new DomainException('From City and To City must exist in the common City Master List.');
            }
        } elseif (! empty($data['route_id'])) {
            $route = Route::with(['originCity', 'destinationCity'])->findOrFail((int) $data['route_id']);
            if (! $route->is_active) {
                throw new DomainException("Selected route [{$route->route_name}] is inactive.");
            }
            if (! $route->originCity || ! $route->originCity->is_active || ! $route->destinationCity || ! $route->destinationCity->is_active) {
                throw new DomainException('Route origin and destination cities must both exist and be active in the City Master List.');
            }

            return $route;
        } else {
            throw new InvalidArgumentException('From City and To City from the City Master List are required.');
        }

        if (! $fromCity->is_active || ! $toCity->is_active) {
            throw new DomainException('Both From City and To City must be active in the City Master List.');
        }

        if (mb_strtolower(trim($fromCity->name)) === mb_strtolower(trim($toCity->name))) {
            throw new InvalidArgumentException('From City and To City must be different.');
        }

        $existingRoute = Route::query()
            ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower(trim($fromCity->name))])
            ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower(trim($toCity->name))])
            ->first();

        if ($existingRoute !== null) {
            if (! $existingRoute->is_active) {
                throw new DomainException("Directional route [{$existingRoute->route_name}] is inactive.");
            }

            return $existingRoute;
        }

        return Route::create([
            'route_name' => "{$fromCity->name} – {$toCity->name}",
            'origin_city' => $fromCity->name,
            'destination_city' => $toCity->name,
            'is_active' => true,
            'is_master_route' => false,
        ]);
    }

    /**
     * Resolve seats either from explicit seat numbers (API/tests) or auto-generated count-only ticket slots.
     *
     * @return array{0: int, 1: array<int, string>, 2: string}
     */
    private function resolveSeatsForBooking(
        mixed $numberOfSeatsInput,
        mixed $seatNumbersInput,
        ?int $busId,
        ?int $otherOfficeId,
        string $travelDate,
        int $routeId,
        ?int $excludeBookingId = null,
        ?string $seatType = null,
        ?int $passengerCount = null,
        ?string $farePerSeat = null,
    ): array {
        $hasExplicitSeats = (is_array($seatNumbersInput) && count(array_filter($seatNumbersInput, fn ($s) => trim((string) $s) !== '')) > 0)
            || (is_string($seatNumbersInput) && trim($seatNumbersInput) !== '');

        if ($hasExplicitSeats) {
            [$numberOfSeats, $seats] = $this->normalizeSeats($numberOfSeatsInput, $seatNumbersInput);

            return [$numberOfSeats, $seats, implode(', ', $seats)];
        }

        $numberOfSeats = (int) $numberOfSeatsInput;
        if ($numberOfSeats < 1) {
            throw new InvalidArgumentException('Number of seats must be at least 1.');
        }

        $usedQuery = BookingSeat::query()
            ->whereDate('travel_date', $travelDate)
            ->where('route_id', $routeId);

        if ($busId !== null) {
            $usedQuery->where('bus_id', $busId);
        } elseif ($otherOfficeId !== null) {
            $usedQuery->whereNull('bus_id')
                ->whereHas('booking', fn ($q) => $q->where('other_office_id', $otherOfficeId));
        }

        if ($excludeBookingId !== null) {
            $usedQuery->where('booking_id', '!=', $excludeBookingId);
        }

        $used = array_flip($usedQuery->lockForUpdate()->pluck('seat_number')->map(fn ($s) => strtoupper(trim((string) $s)))->all());

        $generated = [];
        $counter = 1;
        while (count($generated) < $numberOfSeats) {
            $token = "T-{$counter}";
            $counter++;
            if (! isset($used[$token])) {
                $generated[] = $token;
                $used[$token] = true;
            }
        }

        $summary = ($seatType === 'sitting' && $passengerCount !== null && $farePerSeat !== null)
            ? "{$numberOfSeats} Sitting ({$passengerCount} Pax × ₹{$farePerSeat})"
            : "{$numberOfSeats} Ticket(s)";

        return [$numberOfSeats, $generated, $summary];
    }

    /**
     * @return array{0: int, 1: array<int, string>}
     */
    private function normalizeSeats(mixed $numberOfSeatsInput, mixed $seatNumbersInput): array
    {
        $numberOfSeats = (int) $numberOfSeatsInput;
        if ($numberOfSeats < 1) {
            throw new InvalidArgumentException('Number of seats must be at least 1.');
        }

        $rawSeats = is_string($seatNumbersInput)
            ? explode(',', $seatNumbersInput)
            : (is_array($seatNumbersInput) ? $seatNumbersInput : []);

        $normalized = [];
        foreach ($rawSeats as $seat) {
            $token = strtoupper(trim((string) $seat));
            if ($token !== '') {
                $normalized[] = $token;
            }
        }

        $uniqueSeats = array_values(array_unique($normalized));
        if (count($uniqueSeats) !== count($normalized)) {
            throw new InvalidArgumentException('Duplicate seat numbers entered inside the same booking.');
        }

        if (count($uniqueSeats) !== $numberOfSeats) {
            throw new InvalidArgumentException("Number of seats ({$numberOfSeats}) must match provided unique seat numbers (".count($uniqueSeats).').');
        }

        return [$numberOfSeats, $uniqueSeats];
    }

    /**
     * Resolve booking-type ownership isolation and exact standard commission split.
     *
     * @return array<string, mixed>
     */
    private function resolvePartiesAndSplits(
        BookingType $bookingType,
        ?Bus $bus,
        array $data,
        int $numberOfSeats,
        string $farePerSeat
    ): array {
        $seatType = trim((string) ($data['seat_type'] ?? 'sleeper'));
        if ($seatType === 'sitting') {
            $passengerCount = (int) ($data['passenger_count'] ?? 0);
            if ($passengerCount < 1) {
                throw new InvalidArgumentException('Total passengers count must be at least 1 for Sitting mode.');
            }
            $totalFare = MonetaryCalculator::mul($passengerCount, $farePerSeat);
        } else {
            $totalFare = MonetaryCalculator::mul($numberOfSeats, $farePerSeat);
        }

        if ($bookingType === BookingType::DirectOffice) {
            $ldrRate = '10.00';
            $ldrAmount = MonetaryCalculator::percent($totalFare, $ldrRate);

            return [
                'owner_id' => $bus->owner_id,
                'travel_agent_id' => null,
                'other_office_id' => null,
                'owner_name_snapshot' => $bus->owner->name,
                'agent_name_snapshot' => null,
                'other_office_name_snapshot' => null,
                'total_fare' => $totalFare,
                'ldr_commission_rate' => $ldrRate,
                'ldr_commission_amount' => $ldrAmount,
                'agent_commission_rate' => '0.00',
                'agent_commission_amount' => '0.00',
                'other_office_share_rate' => '0.00',
                'other_office_share_amount' => '0.00',
                'owner_payable_before_supplies' => MonetaryCalculator::sub($totalFare, $ldrAmount),
            ];
        }

        if ($bookingType === BookingType::Agent) {
            if (empty($data['travel_agent_id'])) {
                throw new InvalidArgumentException('Travel Agent is required for Agent bookings.');
            }

            $agent = TravelAgent::findOrFail((int) $data['travel_agent_id']);
            if (! $agent->is_active) {
                throw new DomainException("Travel Agent [{$agent->name}] is inactive.");
            }

            $ldrRate = '5.00';
            $ldrAmount = MonetaryCalculator::percent($totalFare, $ldrRate);

            if (array_key_exists('agent_commission_amount', $data) && $data['agent_commission_amount'] !== null && $data['agent_commission_amount'] !== '') {
                $agentAmount = MonetaryCalculator::normalize($data['agent_commission_amount']);
                if (MonetaryCalculator::cmp($agentAmount, '0.00') < 0) {
                    throw new InvalidArgumentException('Agent commission amount cannot be negative.');
                }

                $maxAgentAllowed = MonetaryCalculator::sub($totalFare, $ldrAmount);
                if (MonetaryCalculator::cmp($agentAmount, $maxAgentAllowed) > 0) {
                    throw new DomainException("Agent commission (₹{$agentAmount}) cannot exceed ₹{$maxAgentAllowed} after 5% SLDR commission.");
                }

                $agentRate = MonetaryCalculator::cmp($totalFare, '0.00') > 0
                    ? number_format(round(((float) $agentAmount / (float) $totalFare) * 100, 2), 2, '.', '')
                    : '0.00';
            } else {
                $agentRate = '10.00';
                $agentAmount = MonetaryCalculator::percent($totalFare, $agentRate);
            }

            $ownerPayable = MonetaryCalculator::sub(MonetaryCalculator::sub($totalFare, $ldrAmount), $agentAmount);

            return [
                'owner_id' => $bus->owner_id,
                'travel_agent_id' => $agent->id,
                'other_office_id' => null,
                'online_platform_name' => null,
                'owner_name_snapshot' => $bus->owner->name,
                'agent_name_snapshot' => $agent->name,
                'other_office_name_snapshot' => null,
                'total_fare' => $totalFare,
                'ldr_commission_rate' => $ldrRate,
                'ldr_commission_amount' => $ldrAmount,
                'agent_commission_rate' => $agentRate,
                'agent_commission_amount' => $agentAmount,
                'platform_commission_rate' => '0.00',
                'platform_commission_amount' => '0.00',
                'other_office_share_rate' => '0.00',
                'other_office_share_amount' => '0.00',
                'owner_payable_before_supplies' => $ownerPayable,
            ];
        }

        if ($bookingType === BookingType::OnlinePlatform) {
            $platformName = trim((string) ($data['online_platform_name'] ?? ''));
            if ($platformName === '') {
                throw new InvalidArgumentException('Online Platform (e.g. RedBus, AbhiBus) is required for Online Platform bookings.');
            }

            $platformRate = Booking::DEFAULT_ONLINE_PLATFORM_RATE;
            $ldrRate = $bus->effectiveOnlineOfficeCommissionRate();

            $combinedRate = MonetaryCalculator::add($platformRate, $ldrRate);
            if (MonetaryCalculator::cmp($combinedRate, '100.00') > 0) {
                throw new DomainException("Combined Platform ({$platformRate}%) + Office ({$ldrRate}%) commission cannot exceed 100%.");
            }

            $platformAmount = MonetaryCalculator::percent($totalFare, $platformRate);
            $ldrAmount = MonetaryCalculator::percent($totalFare, $ldrRate);
            $ownerPayable = MonetaryCalculator::sub(
                MonetaryCalculator::sub($totalFare, $platformAmount),
                $ldrAmount
            );

            return [
                'owner_id' => $bus->owner_id,
                'travel_agent_id' => null,
                'other_office_id' => null,
                'online_platform_name' => $platformName,
                'owner_name_snapshot' => $bus->owner->name,
                'agent_name_snapshot' => null,
                'other_office_name_snapshot' => null,
                'total_fare' => $totalFare,
                'ldr_commission_rate' => $ldrRate,
                'ldr_commission_amount' => $ldrAmount,
                'agent_commission_rate' => '0.00',
                'agent_commission_amount' => '0.00',
                'platform_commission_rate' => $platformRate,
                'platform_commission_amount' => $platformAmount,
                'other_office_share_rate' => '0.00',
                'other_office_share_amount' => '0.00',
                'owner_payable_before_supplies' => $ownerPayable,
            ];
        }

        // Other Office booking: strictly isolated from Bus Master & Bus Owner Ledger (bus_id = NULL, owner_id = NULL)
        if (empty($data['other_office_id'])) {
            throw new InvalidArgumentException('Other Office is required for Other Office bookings.');
        }

        $otherOffice = OtherOffice::findOrFail((int) $data['other_office_id']);
        if (! $otherOffice->is_active) {
            throw new DomainException("Other Office [{$otherOffice->office_name}] is inactive.");
        }

        $ldrRate = '10.00';
        $otherOfficeRate = '90.00';
        $ldrAmount = MonetaryCalculator::percent($totalFare, $ldrRate);
        $otherOfficeShare = MonetaryCalculator::sub($totalFare, $ldrAmount);

        return [
            'owner_id' => null,
            'travel_agent_id' => null,
            'other_office_id' => $otherOffice->id,
            'owner_name_snapshot' => null,
            'agent_name_snapshot' => null,
            'other_office_name_snapshot' => $otherOffice->office_name,
            'total_fare' => $totalFare,
            'ldr_commission_rate' => $ldrRate,
            'ldr_commission_amount' => $ldrAmount,
            'agent_commission_rate' => '0.00',
            'agent_commission_amount' => '0.00',
            'other_office_share_rate' => $otherOfficeRate,
            'other_office_share_amount' => $otherOfficeShare,
            'owner_payable_before_supplies' => '0.00',
        ];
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
            throw new DomainException("Cannot {$operation}: Booking belongs to Finalized Voucher [{$finalizedVoucher->voucher_number}]. Admin must reopen the voucher first.");
        }
    }

    private function assertAdmin(User $actor, string $message): void
    {
        if (! $actor->hasRole('Admin')) {
            throw new DomainException($message);
        }
    }
}
