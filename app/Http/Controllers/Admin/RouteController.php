<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRouteRequest;
use App\Http\Requests\Admin\UpdateRouteRequest;
use App\Models\City;
use App\Models\Route;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RouteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Route::class);

        $query = Route::query()->orderBy('route_name');

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('route_name', 'like', "%{$term}%")
                    ->orWhere('origin_city', 'like', "%{$term}%")
                    ->orWhere('destination_city', 'like', "%{$term}%");
            });
        }

        return response()->json([
            'routes' => $query->paginate(50),
        ]);
    }

    public function store(StoreRouteRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Route::class);

        $validated = $request->validated();
        $originCity = $this->resolveCityName($validated['from_city_id'] ?? null, $validated['origin_city'] ?? null);
        $destinationCity = $this->resolveCityName($validated['to_city_id'] ?? null, $validated['destination_city'] ?? null);
        $routeName = trim((string) ($validated['route_name'] ?? '')) !== ''
            ? trim((string) $validated['route_name'])
            : "{$originCity} - {$destinationCity}";

        $route = Route::create([
            'origin_city' => $originCity,
            'destination_city' => $destinationCity,
            'route_name' => $routeName,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->actionResponse($request, ['route' => $route], 'Route created.', 201);
    }

    public function update(UpdateRouteRequest $request, Route $route): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $route);

        $validated = $request->validated();
        $originCity = array_key_exists('from_city_id', $validated) || array_key_exists('origin_city', $validated)
            ? $this->resolveCityName($validated['from_city_id'] ?? null, $validated['origin_city'] ?? null)
            : $route->origin_city;
        $destinationCity = array_key_exists('to_city_id', $validated) || array_key_exists('destination_city', $validated)
            ? $this->resolveCityName($validated['to_city_id'] ?? null, $validated['destination_city'] ?? null)
            : $route->destination_city;

        $payload = [
            'origin_city' => $originCity,
            'destination_city' => $destinationCity,
        ];

        if (array_key_exists('route_name', $validated) && trim((string) $validated['route_name']) !== '') {
            $payload['route_name'] = trim((string) $validated['route_name']);
        } elseif ($originCity !== $route->origin_city || $destinationCity !== $route->destination_city) {
            $payload['route_name'] = "{$originCity} - {$destinationCity}";
        }

        if (array_key_exists('is_active', $validated)) {
            $payload['is_active'] = (bool) $validated['is_active'];
        }

        $route->update($payload);

        return $this->actionResponse($request, ['route' => $route->fresh()], 'Route updated.');
    }

    private function resolveCityName(?int $cityId, ?string $cityName): string
    {
        if ($cityId !== null) {
            $city = City::find($cityId);
            if ($city) {
                return $city->name;
            }
        }

        $matched = City::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim((string) $cityName))])->first();

        return $matched ? $matched->name : trim((string) $cityName);
    }
}
