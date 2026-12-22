<?php

namespace App\Http\Requests\Admin;

use App\Models\City;
use App\Models\Route;
use Illuminate\Validation\Validator;

class StoreRouteRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'from_city_id' => ['required_without:origin_city', 'nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['required_without:destination_city', 'nullable', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'origin_city' => ['required_without:from_city_id', 'nullable', 'string', 'max:80'],
            'destination_city' => ['required_without:to_city_id', 'nullable', 'string', 'max:80'],
            'route_name' => ['nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'bus_ids' => ['sometimes', 'array'],
            'bus_ids.*' => ['integer', 'exists:buses,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $from = $this->filled('from_city_id')
                    ? City::find((int) $this->input('from_city_id'))
                    : City::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $this->input('origin_city')))])->first();
                $to = $this->filled('to_city_id')
                    ? City::find((int) $this->input('to_city_id'))
                    : City::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $this->input('destination_city')))])->first();

                if (! $from || ! $from->is_active) {
                    $validator->errors()->add('from_city_id', 'Origin city must exist and be active in the City Master List.');
                }
                if (! $to || ! $to->is_active) {
                    $validator->errors()->add('to_city_id', 'Destination city must exist and be active in the City Master List.');
                }

                if ($from && $to) {
                    if (mb_strtolower(trim($from->name)) === mb_strtolower(trim($to->name))) {
                        $validator->errors()->add('to_city_id', 'Origin and Destination cities must be different.');

                        return;
                    }

                    $dup = Route::query()
                        ->where('is_master_route', true)
                        ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower(trim($from->name))])
                        ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower(trim($to->name))])
                        ->exists();

                    if ($dup) {
                        $validator->errors()->add('route_name', 'This directional route already exists.');
                    }
                }
            },
        ];
    }
}
