<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusRequest;
use App\Http\Requests\Admin\UpdateBusRequest;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\Route as TravelRoute;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', Bus::class);

        $query = Bus::query()
            ->with(['owner', 'currentRoute', 'bookings' => fn ($q) => $q->with('route')->latest('travel_date')->latest('id')->limit(1)])
            ->orderBy('bus_number');

        if ($request->filled('owner_id')) {
            $query->where('owner_id', (int) $request->input('owner_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where('bus_number', 'like', "%{$term}%");
        }

        $buses = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['buses' => $buses]);
        }

        return view('admin.buses.index', [
            'buses' => $buses,
            'owners' => BusOwner::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'routes' => TravelRoute::query()->where('is_active', true)->orderBy('route_name')->get(['id', 'route_name']),
        ]);
    }

    public function store(StoreBusRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Bus::class);

        $bus = Bus::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ])->load(['owner', 'currentRoute']);

        return $this->actionResponse($request, ['bus' => $bus], 'Bus created.', 201);
    }

    public function show(Request $request, Bus $bus): JsonResponse|View
    {
        $this->authorize('view', $bus);

        $bus->load(['owner', 'currentRoute', 'bookings' => fn ($q) => $q->with('route')->latest('travel_date')->latest('id')->limit(10)]);

        if ($request->wantsJson()) {
            return response()->json(['bus' => $bus]);
        }

        return view('admin.buses.show', [
            'bus' => $bus,
            'owners' => BusOwner::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'routes' => TravelRoute::query()->where('is_active', true)->orderBy('route_name')->get(['id', 'route_name']),
        ]);
    }

    public function update(UpdateBusRequest $request, Bus $bus): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $bus);

        $bus->update($request->validated());

        return $this->actionResponse($request, ['bus' => $bus->fresh()->load(['owner', 'currentRoute'])], 'Bus updated.');
    }
}
