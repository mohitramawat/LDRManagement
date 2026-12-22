<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRouteRequest;
use App\Http\Requests\Admin\UpdateRouteRequest;
use App\Models\Bus;
use App\Models\City;
use App\Models\Route;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', Route::class);

        $query = Route::query()->where('is_master_route', true)->with(['buses.owner'])->orderBy('route_name');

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

        $routes = $query->paginate(50)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['routes' => $routes]);
        }

        return view('admin.routes.index', [
            'routes' => $routes,
            'cities' => City::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'buses' => Bus::query()->with('owner')->where('is_active', true)->orderBy('bus_number')->get(['id', 'bus_number', 'owner_id', 'current_route_id']),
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

        $route = DB::transaction(function () use ($request, $validated, $originCity, $destinationCity, $routeName): Route {
            // If a hidden booking journey pair already exists for this city pair, promote it to an Admin master route.
            $existingHidden = Route::query()
                ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower($originCity)])
                ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower($destinationCity)])
                ->first();

            if ($existingHidden !== null) {
                $existingHidden->update([
                    'origin_city' => $originCity,
                    'destination_city' => $destinationCity,
                    'route_name' => $routeName,
                    'is_active' => $request->boolean('is_active', true),
                    'is_master_route' => true,
                ]);
                $route = $existingHidden;
            } else {
                $route = Route::create([
                    'origin_city' => $originCity,
                    'destination_city' => $destinationCity,
                    'route_name' => $routeName,
                    'is_active' => $request->boolean('is_active', true),
                    'is_master_route' => true,
                ]);
            }

            $busIds = array_map('intval', $validated['bus_ids'] ?? []);
            if ($busIds !== []) {
                Bus::whereIn('id', $busIds)->update(['current_route_id' => $route->id]);
            }

            return $route->load('buses');
        });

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

        DB::transaction(function () use ($route, $payload, $validated): void {
            $route->update($payload);

            if (! empty($validated['bus_ids_submitted']) || array_key_exists('bus_ids', $validated)) {
                $busIds = array_map('intval', $validated['bus_ids'] ?? []);
                Bus::where('current_route_id', $route->id)
                    ->when($busIds !== [], fn ($q) => $q->whereNotIn('id', $busIds))
                    ->update(['current_route_id' => null]);

                if ($busIds !== []) {
                    $route->update(['is_master_route' => true]);
                    Bus::whereIn('id', $busIds)->update(['current_route_id' => $route->id]);
                }
            }
        });

        return $this->actionResponse($request, ['route' => $route->fresh()->load('buses')], 'Route updated.');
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
