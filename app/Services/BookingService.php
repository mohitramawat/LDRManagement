<?php

namespace App\Services;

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
    ) {}

    /**
     * Create a new booking and its seats atomically inside a DB transaction.
     */
    public function create(array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($data, $actor): Booking {
            $bookingType = $this->normalizeBookingType($data['booking_type'] ?? null);
            $travelDate = $this->normalizeDate($data['travel_date'] ?? null, 'Travel date');
            $bus = $this->resolveActiveBus($data['bus_id'] ?? null);
            $route = $this->resolveActiveRouteFromCityMaster($data);

            $customerName = trim((string) ($data['customer_name'] ?? ''));
            $customerMobile = trim((string) ($data['customer_mobile'] ?? ''));
            if ($customerName === '' || $customerMobile === '') {
                throw new InvalidArgumentException('Customer name and mobile number are mandatory.');
            }

            [$numberOfSeats, $seats] = $this->normalizeSeats($data['number_of_seats'] ?? null, $data['seat_numbers'] ?? null);
            $farePerSeat = MonetaryCalculator::normalize($data['fare_per_seat'] ?? '0');
            if (! MonetaryCalculator::isPositive($farePerSeat)) {
                throw new InvalidArgumentException('Fare per seat must be greater than zero.');
            }

            $parties = $this->resolvePartiesAndSplits($bookingType, $bus, $data, $numberOfSeats, $farePerSeat);

            // Prevent duplicate seat allocation inside bus + travel_date + route_id scope
            $alreadyBooked = BookingSeat::query()
                ->where('bus_id', $bus->id)
                ->whereDate('travel_date', $travelDate)
                ->where('route_id', $route->id)
                ->whereIn('seat_number', $seats)
                ->lockForUpdate()
                ->pluck('seat_number')
                ->all();

            if ($alreadyBooked !== []) {
                throw new DomainException('Seat(s) already booked for this Bus, Travel Date, and Route: '.implode(', ', $alreadyBooked));
            }

            try {
                $booking = Booking::create([
                    'booking_reference' => $this->references->bookingReference(),
                    'booking_type' => $bookingType,
                    'travel_date' => $travelDate,
                    'bus_id' => $bus->id,
                    'route_id' => $route->id,
                    'owner_id' => $parties['owner_id'],
                    'travel_agent_id' => $parties['travel_agent_id'],
                    'other_office_id' => $parties['other_office_id'],
                    'customer_name' => $customerName,
                    'customer_mobile' => $customerMobile,
                    'number_of_seats' => $numberOfSeats,
                    'seat_numbers_summary' => implode(', ', $seats),
                    'fare_per_seat' => $farePerSeat,
                    'total_fare' => $parties['total_fare'],
                    'bus_number_snapshot' => $bus->bus_number,
                    'owner_name_snapshot' => $parties['owner_name_snapshot'],
                    'route_name_snapshot' => $route->route_name,
                    'agent_name_snapshot' => $parties['agent_name_snapshot'],
                    'other_office_name_snapshot' => $parties['other_office_name_snapshot'],
                    'ldr_commission_rate' => $parties['ldr_commission_rate'],
                    'ldr_commission_amount' => $parties['ldr_commission_amount'],
                    'agent_commission_rate' => $parties['agent_commission_rate'],
                    'agent_commission_amount' => $parties['agent_commission_amount'],
                    'other_office_share_rate' => $parties['other_office_share_rate'],
                    'other_office_share_amount' => $parties['other_office_share_amount'],
                    'owner_payable_before_supplies' => $parties['owner_payable_before_supplies'],
                    'created_by' => $actor->id,
                ]);

                $now = now();
                $storedTravelDate = $booking->fromDateTime($booking->travel_date);
                $seatRows = array_map(fn (string $seat): array => [
                    'booking_id' => $booking->id,
                    'bus_id' => $bus->id,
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

            return $booking->load(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats']);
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
            $bus = array_key_exists('bus_id', $data)
                ? $this->resolveActiveBus($data['bus_id'])
                : Bus::with('owner')->findOrFail($booking->bus_id);
            $route = (isset($data['from_city_id']) || isset($data['to_city_id']) || isset($data['origin_city']) || isset($data['destination_city']) || isset($data['route_id']))
                ? $this->resolveActiveRouteFromCityMaster($data)
                : Route::findOrFail($booking->route_id);

            $customerName = trim((string) ($data['customer_name'] ?? $booking->customer_name));
            $customerMobile = trim((string) ($data['customer_mobile'] ?? $booking->customer_mobile));
            if ($customerName === '' || $customerMobile === '') {
                throw new InvalidArgumentException('Customer name and mobile number are mandatory.');
            }

            $existingSeats = $booking->seats()->orderBy('id')->pluck('seat_number')->all();
            [$numberOfSeats, $seats] = $this->normalizeSeats(
                $data['number_of_seats'] ?? $booking->number_of_seats,
                $data['seat_numbers'] ?? $existingSeats
            );
            $farePerSeat = MonetaryCalculator::normalize($data['fare_per_seat'] ?? $booking->fare_per_seat);
            if (! MonetaryCalculator::isPositive($farePerSeat)) {
                throw new InvalidArgumentException('Fare per seat must be greater than zero.');
            }

            $parties = $this->resolvePartiesAndSplits($bookingType, $bus, [
                'travel_agent_id' => $data['travel_agent_id'] ?? $booking->travel_agent_id,
                'other_office_id' => $data['other_office_id'] ?? $booking->other_office_id,
            ], $numberOfSeats, $farePerSeat);

            // Check seat conflicts excluding this booking's own seats
            $conflicts = BookingSeat::query()
                ->where('bus_id', $bus->id)
                ->whereDate('travel_date', $travelDate)
                ->where('route_id', $route->id)
                ->whereIn('seat_number', $seats)
                ->where('booking_id', '!=', $booking->id)
                ->lockForUpdate()
                ->pluck('seat_number')
                ->all();

            if ($conflicts !== []) {
                throw new DomainException('Seat(s) already booked by another booking: '.implode(', ', $conflicts));
            }

            // Clear seats first if scope changed cleanly or replace seat allocations atomically
            BookingSeat::where('booking_id', $booking->id)->delete();

            $booking->update([
                'booking_type' => $bookingType,
                'travel_date' => $travelDate,
                'bus_id' => $bus->id,
                'route_id' => $route->id,
                'owner_id' => $parties['owner_id'],
                'travel_agent_id' => $parties['travel_agent_id'],
                'other_office_id' => $parties['other_office_id'],
                'customer_name' => $customerName,
                'customer_mobile' => $customerMobile,
                'number_of_seats' => $numberOfSeats,
                'seat_numbers_summary' => implode(', ', $seats),
                'fare_per_seat' => $farePerSeat,
                'total_fare' => $parties['total_fare'],
                'bus_number_snapshot' => $bus->bus_number,
                'owner_name_snapshot' => $parties['owner_name_snapshot'],
                'route_name_snapshot' => $route->route_name,
                'agent_name_snapshot' => $parties['agent_name_snapshot'],
                'other_office_name_snapshot' => $parties['other_office_name_snapshot'],
                'ldr_commission_rate' => $parties['ldr_commission_rate'],
                'ldr_commission_amount' => $parties['ldr_commission_amount'],
                'agent_commission_rate' => $parties['agent_commission_rate'],
                'agent_commission_amount' => $parties['agent_commission_amount'],
                'other_office_share_rate' => $parties['other_office_share_rate'],
                'other_office_share_amount' => $parties['other_office_share_amount'],
                'owner_payable_before_supplies' => $parties['owner_payable_before_supplies'],
                'updated_by' => $actor->id,
            ]);

            $now = now();
            $storedTravelDate = $booking->fromDateTime($booking->travel_date);
            BookingSeat::insert(array_map(fn (string $seat): array => [
                'booking_id' => $booking->id,
                'bus_id' => $bus->id,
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
                    'travel_date_snapshot' => $travelDate,
                    'route_id_snapshot' => $route->id,
                    'number_of_seats_snapshot' => $numberOfSeats,
                    'gross_fare_snapshot' => $parties['total_fare'],
                    'ldr_commission_snapshot' => $parties['ldr_commission_amount'],
                    'agent_commission_snapshot' => $parties['agent_commission_amount'],
                    'net_owner_payable_snapshot' => $parties['owner_payable_before_supplies'],
                ]);
            }

            return $booking->fresh(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats']);
        });
    }

    /**
     * Admin-only permanent booking deletion obeying finalized-voucher guards,
     * reverse payment chain cleanup, customer credit retention, Other Office payout preservation,
     * and non-financial DEC-B05-log creation.
     */
    public function permanentDelete(int $bookingId, User $actor): BookingDeletionLog
    {
        $this->assertAdmin($actor, 'Only Admin can permanently delete bookings.');

        return DB::transaction(function () use ($bookingId, $actor): BookingDeletionLog {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
            $this->assertNoFinalizedVoucherLock($booking->id, 'permanently delete booking');

            // Detach from draft/reopened voucher bridge rows (owner_payments remain untouched)
            OwnerVoucherBooking::where('booking_id', $booking->id)->delete();

            // Reverse topological order (newest id first) guarantees child leaves delete before older self-FK targets across multi-step chains
            $paymentIds = BookingPayment::where('booking_id', $booking->id)
                ->orderByDesc('id')
                ->pluck('id');

            foreach ($paymentIds as $paymentId) {
                BookingPayment::where('id', $paymentId)->delete();
            }

            $bookingReference = $booking->booking_reference;

            // Cascades booking_seats via composite FK; sets customer_credits.source_booking_id = NULL; leaves other_office_payments untouched
            $booking->delete();

            return BookingDeletionLog::create([
                'booking_reference' => $bookingReference,
                'deleted_by' => $actor->id,
                'deleted_at' => now(),
            ]);
        });
    }

    /**
     * List already booked seat numbers for a specific Bus + Travel Date + Route.
     *
     * @return array<int, string>
     */
    public function getOccupiedSeats(int $busId, string $travelDate, int $routeId): array
    {
        return BookingSeat::query()
            ->where('bus_id', $busId)
            ->whereDate('travel_date', $this->normalizeDate($travelDate, 'Travel date'))
            ->where('route_id', $routeId)
            ->orderBy('seat_number')
            ->pluck('seat_number')
            ->all();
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

    private function resolveActiveBus(mixed $busId): Bus
    {
        if (! $busId) {
            throw new InvalidArgumentException('Bus selection from Bus Master is mandatory for every booking.');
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
        ]);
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
        Bus $bus,
        array $data,
        int $numberOfSeats,
        string $farePerSeat
    ): array {
        $totalFare = MonetaryCalculator::mul($numberOfSeats, $farePerSeat);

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
            $agentRate = '10.00';
            $ldrAmount = MonetaryCalculator::percent($totalFare, $ldrRate);
            $agentAmount = MonetaryCalculator::percent($totalFare, $agentRate);
            $ownerPayable = MonetaryCalculator::sub(MonetaryCalculator::sub($totalFare, $ldrAmount), $agentAmount);

            return [
                'owner_id' => $bus->owner_id,
                'travel_agent_id' => $agent->id,
                'other_office_id' => null,
                'owner_name_snapshot' => $bus->owner->name,
                'agent_name_snapshot' => $agent->name,
                'other_office_name_snapshot' => null,
                'total_fare' => $totalFare,
                'ldr_commission_rate' => $ldrRate,
                'ldr_commission_amount' => $ldrAmount,
                'agent_commission_rate' => $agentRate,
                'agent_commission_amount' => $agentAmount,
                'other_office_share_rate' => '0.00',
                'other_office_share_amount' => '0.00',
                'owner_payable_before_supplies' => $ownerPayable,
            ];
        }

        // Other Office booking: strictly isolated from Bus Owner Ledger (owner_id = NULL)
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
