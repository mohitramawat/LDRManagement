<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingType;
use App\Models\Booking;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBookingRequest extends StoreBookingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'booking_type' => ['sometimes', Rule::enum(BookingType::class)],
            'bus_id' => ['sometimes', 'nullable', 'prohibited_if:booking_type,other_office', 'integer', 'exists:buses,id'],
            'from_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'origin_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'destination_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'route_id' => ['sometimes', 'nullable', 'integer', 'exists:routes,id'],
            'travel_date' => ['sometimes', 'date'],
            'travel_agent_id' => ['sometimes', 'nullable', 'integer', 'exists:travel_agents,id'],
            'other_office_id' => ['sometimes', 'nullable', 'integer', 'exists:other_offices,id'],
            'online_platform_name' => ['sometimes', 'required_if:booking_type,online_platform', 'nullable', 'string', 'max:60'],
            'online_booking_reference' => ['sometimes', 'nullable', 'string', 'max:100'],
            'customer_name' => ['sometimes', 'string', 'max:120'],
            'customer_mobile' => ['sometimes', 'string', 'max:20'],
            'passenger_notes' => ['prohibited'],
            'seat_type' => ['sometimes', 'nullable', Rule::in(['sleeper', 'sitting'])],
            'number_of_seats' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'passenger_count' => ['sometimes', 'nullable', 'required_if:seat_type,sitting', 'integer', 'min:1', 'max:500'],
            'seat_numbers' => ['sometimes', 'nullable', 'array'],
            'seat_numbers.*' => ['required', 'string', 'max:20'],
            'fare_per_seat' => ['sometimes', 'numeric', 'gt:0'],
            'agent_commission_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $bookingParam = $this->route('booking');
                $current = $bookingParam instanceof Booking ? $bookingParam : Booking::find((int) $bookingParam);
                $effectiveType = (string) ($this->input('booking_type') ?? $current?->booking_type?->value ?? '');

                $this->validateBookingDomainConstraints($validator, false, $effectiveType);
            },
        ];
    }
}
