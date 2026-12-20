<?php

namespace App\Http\Requests\Admin;

use App\Models\City;
use App\Models\Route;
use Illuminate\Validation\Validator;

class UpdateRouteRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'from_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['sometimes', 'nullable', 'integer', 'exists:cities,id', 'different:from_city_id'],
            'origin_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'destination_city' => ['sometimes', 'nullable', 'string', 'max:80'],
            'route_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'bus_ids_submitted' => ['sometimes', 'boolean'],
            'bus_ids' => ['sometimes', 'array'],
            'bus_ids.*' => ['integer', 'exists:buses,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $route = $this->route('route');
                $routeId = is_object($route) ? $route->getKey() : (int) $route;
                $current = Route::find($routeId);
                if (! $current) {
                    return;
                }

                $originName = $this->filled('from_city_id')
                    ? City::find((int) $this->input('from_city_id'))?->name
                    : ($this->has('origin_city') ? trim((string) $this->input('origin_city')) : $current->origin_city);

                $destName = $this->filled('to_city_id')
                    ? City::find((int) $this->input('to_city_id'))?->name
                    : ($this->has('destination_city') ? trim((string) $this->input('destination_city')) : $current->destination_city);

                if ($originName && $destName) {
                    if (mb_strtolower($originName) === mb_strtolower($destName)) {
                        $validator->errors()->add('to_city_id', 'Origin and Destination cities must be different.');

                        return;
                    }

                    $dup = Route::query()
                        ->where('id', '!=', $routeId)
                        ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower($originName)])
                        ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower($destName)])
                        ->exists();

                    if ($dup) {
                        $validator->errors()->add('route_name', 'This directional route already exists.');
                    }
                }
            },
        ];
    }
}
