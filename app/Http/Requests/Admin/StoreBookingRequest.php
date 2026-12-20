<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\UpiProvider;
use App\Models\Bus;
use App\Models\City;
use App\Models\Route;
use App\Services\Support\MonetaryCalculator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'booking_type' => ['required', Rule::enum(BookingType::class)],
            'bus_id' => ['required_unless:booking_type,other_office', 'prohibited_if:booking_type,other_office', 'nullable', 'integer', 'exists:buses,id'],
            'from_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['nullable', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'origin_city' => ['required_if:booking_type,other_office', 'nullable', 'string', 'max:80'],
            'destination_city' => ['required_if:booking_type,other_office', 'nullable', 'string', 'max:80'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'travel_date' => ['required', 'date'],
            'travel_agent_id' => ['required_if:booking_type,agent', 'nullable', 'integer', 'exists:travel_agents,id'],
            'other_office_id' => ['required_if:booking_type,other_office', 'nullable', 'integer', 'exists:other_offices,id'],
            'online_platform_name' => ['required_if:booking_type,online_platform', 'nullable', 'string', 'max:60'],
            'online_booking_reference' => ['nullable', 'string', 'max:100'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_mobile' => ['required', 'string', 'max:20'],
            'passenger_notes' => ['prohibited'],
            'seat_type' => ['nullable', Rule::in(['sleeper', 'sitting'])],
            'number_of_seats' => ['required', 'integer', 'min:1', 'max:500'],
            'passenger_count' => ['nullable', 'required_if:seat_type,sitting', 'integer', 'min:1', 'max:500'],
            'seat_numbers' => ['nullable', 'array'],
            'seat_numbers.*' => ['required', 'string', 'max:20'],
            'fare_per_seat' => ['required', 'numeric', 'gt:0'],
            'agent_commission_amount' => ['nullable', 'prohibited_unless:booking_type,agent', 'numeric', 'min:0'],

            // Inline initial payment (Always confirmed: Cash / Online / Partial Office+Bus)
            'payment_option' => ['nullable', Rule::in(['cash', 'online', 'partial'])],
            'payment_date' => ['nullable', 'date'],
            'online_payment_mode' => ['nullable', Rule::in(['upi', 'bank_transfer', 'card', 'other'])],
            'upi_provider' => ['nullable', Rule::enum(UpiProvider::class)],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'office_paid_amount' => ['nullable', 'numeric', 'min:0'],
            'office_payment_mode' => ['nullable', Rule::enum(BookingPaymentMode::class)],
            'bus_paid_amount' => ['nullable', 'numeric', 'min:0'],
            'bus_payment_mode' => ['nullable', Rule::enum(BookingPaymentMode::class)],
            'payment_notes' => ['nullable', 'string'],
            'bus_payment_notes' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateBookingDomainConstraints($validator, true, (string) $this->input('booking_type', ''));
            },
        ];
    }

    protected function validateBookingDomainConstraints(Validator $validator, bool $requireLocation, string $effectiveType): void
    {
        $isOtherOffice = $effectiveType === BookingType::OtherOffice->value;

        if (! $isOtherOffice && $this->filled('bus_id')) {
            $bus = Bus::with('owner')->find((int) $this->input('bus_id'));
            if ($bus && (! $bus->is_active || ! $bus->owner?->is_active)) {
                $validator->errors()->add('bus_id', 'Selected Bus and its Owner must be active.');
            }
        }

        if ($effectiveType === BookingType::Agent->value && $this->filled('agent_commission_amount') && $this->filled('number_of_seats') && $this->filled('fare_per_seat')) {
            $billableQty = $this->input('seat_type') === 'sitting' && $this->filled('passenger_count')
                ? (int) $this->input('passenger_count')
                : (int) $this->input('number_of_seats');
            $totalFare = MonetaryCalculator::mul($billableQty, (string) $this->input('fare_per_seat'));
            $ldr = MonetaryCalculator::percent($totalFare, '5.00');
            $agentCut = MonetaryCalculator::normalize((string) $this->input('agent_commission_amount'));
            if (MonetaryCalculator::cmp(MonetaryCalculator::add($ldr, $agentCut), $totalFare) > 0) {
                $validator->errors()->add('agent_commission_amount', 'Agent commission plus 5% SLDR commission cannot exceed Total Ticket Fare.');
            }
        }

        if ($isOtherOffice) {
            $origin = trim((string) $this->input('origin_city', ''));
            $destination = trim((string) $this->input('destination_city', ''));

            if ($this->filled('from_city_id') && $this->filled('to_city_id')) {
                $from = City::find((int) $this->input('from_city_id'));
                $to = City::find((int) $this->input('to_city_id'));
                if ($from && $to && mb_strtolower(trim($from->name)) === mb_strtolower(trim($to->name))) {
                    $validator->errors()->add('to_city_id', 'Origin and Destination must be different.');
                }
            } elseif ($origin !== '' && $destination !== '') {
                if (mb_strtolower($origin) === mb_strtolower($destination)) {
                    $validator->errors()->add('destination_city', 'Origin and Destination must be different.');
                }
            } elseif ($requireLocation && ! $this->filled('route_id')) {
                $validator->errors()->add('origin_city', 'Origin and Destination are required for Other Office bookings.');
            }
        } else {
            if ($this->filled('from_city_id') || $this->filled('to_city_id')) {
                $from = City::find((int) $this->input('from_city_id'));
                $to = City::find((int) $this->input('to_city_id'));
                if (! $from || ! $from->is_active) {
                    $validator->errors()->add('from_city_id', 'From City must be an active City Master record.');
                }
                if (! $to || ! $to->is_active) {
                    $validator->errors()->add('to_city_id', 'To City must be an active City Master record.');
                }
                if ($from && $to && mb_strtolower(trim($from->name)) === mb_strtolower(trim($to->name))) {
                    $validator->errors()->add('to_city_id', 'From City and To City must be different.');
                }
            } elseif ($this->filled('route_id')) {
                $route = Route::with(['originCity', 'destinationCity'])->find((int) $this->input('route_id'));
                if (! $route || ! $route->is_active || ! $route->originCity?->is_active || ! $route->destinationCity?->is_active) {
                    $validator->errors()->add('route_id', 'Selected route and its origin/destination cities must be active in City Master.');
                }
            } elseif ($requireLocation && ! ($this->filled('origin_city') && $this->filled('destination_city'))) {
                $validator->errors()->add('from_city_id', 'From City and To City must be selected from City Master.');
            }
        }

        if ($this->has('seat_numbers') && $this->has('number_of_seats')) {
            $seats = array_values(array_unique(array_filter(array_map(
                fn ($s) => strtoupper(trim((string) $s)),
                (array) $this->input('seat_numbers', [])
            ))));

            if (count($seats) !== (int) $this->input('number_of_seats')) {
                $validator->errors()->add('seat_numbers', 'Unique seat count must match Number of Seats.');
            }
        }

        if ($this->input('payment_option') === 'partial') {
            $officePaid = MonetaryCalculator::normalize($this->input('office_paid_amount', '0'));
            $busPaid = MonetaryCalculator::normalize($this->input('bus_paid_amount', '0'));

            if (! MonetaryCalculator::isPositive($officePaid) && ! MonetaryCalculator::isPositive($busPaid)) {
                $validator->errors()->add('office_paid_amount', 'Enter an Office Paid amount and/or a Bus amount greater than zero for Partial Payment.');
            }

            if ($this->filled('number_of_seats') && $this->filled('fare_per_seat') && is_numeric($this->input('fare_per_seat'))) {
                $totalFare = MonetaryCalculator::mul((int) $this->input('number_of_seats'), $this->input('fare_per_seat'));
                $combined = MonetaryCalculator::add($officePaid, $busPaid);
                if (MonetaryCalculator::cmp($combined, $totalFare) !== 0) {
                    $validator->errors()->add('office_paid_amount', 'Combined Office + Bus/Driver payment must equal Total Fare (no unpaid due).');
                }
            }
        }
    }
}
