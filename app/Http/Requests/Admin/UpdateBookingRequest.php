<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingType;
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
            'bus_id' => ['sometimes', 'integer', 'exists:buses,id'],
            'from_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'origin_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'destination_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'route_id' => ['sometimes', 'nullable', 'integer', 'exists:routes,id'],
            'travel_date' => ['sometimes', 'date'],
            'travel_agent_id' => ['sometimes', 'nullable', 'integer', 'exists:travel_agents,id'],
            'other_office_id' => ['sometimes', 'nullable', 'integer', 'exists:other_offices,id'],
            'customer_name' => ['sometimes', 'string', 'max:120'],
            'customer_mobile' => ['sometimes', 'string', 'max:20'],
            'passenger_notes' => ['prohibited'],
            'number_of_seats' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'seat_numbers' => ['sometimes', 'array', 'min:1'],
            'seat_numbers.*' => ['required', 'string', 'max:20'],
            'fare_per_seat' => ['sometimes', 'numeric', 'gt:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateBookingDomainConstraints($validator, false);
            },
        ];
    }
}
