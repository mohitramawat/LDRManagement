<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusRequest;
use App\Http\Requests\Admin\UpdateBusRequest;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\Route as TravelRoute;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'routes' => TravelRoute::query()->where('is_master_route', true)->where('is_active', true)->orderBy('route_name')->get(['id', 'route_name']),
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
            'routes' => TravelRoute::query()->where('is_master_route', true)->where('is_active', true)->orderBy('route_name')->get(['id', 'route_name']),
        ]);
    }

    public function update(UpdateBusRequest $request, Bus $bus): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $bus);

        $bus->update($request->validated());

        return $this->actionResponse($request, ['bus' => $bus->fresh()->load(['owner', 'currentRoute'])], 'Bus updated.');
    }

    public function destroy(Request $request, Bus $bus): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $bus);

        $busNumber = $bus->bus_number;

        $this->runService(function () use ($bus, $busNumber): void {
            $blockers = [];

            $bookingsCount = DB::table('bookings')->where('bus_id', $bus->id)->count();
            if ($bookingsCount > 0) {
                $blockers[] = "{$bookingsCount} booking(s)";
            }

            $vouchersCount = DB::table('owner_vouchers')->where('bus_id', $bus->id)->count();
            if ($vouchersCount > 0) {
                $blockers[] = "{$vouchersCount} voucher(s)";
            }

            $suppliesCount = DB::table('daily_bus_supplies')->where('bus_id', $bus->id)->count();
            if ($suppliesCount > 0) {
                $blockers[] = "{$suppliesCount} daily supply entry(ies)";
            }

            $paymentsCount = DB::table('owner_payments')->where('bus_id', $bus->id)->count();
            if ($paymentsCount > 0) {
                $blockers[] = "{$paymentsCount} owner payment(s)";
            }

            if ($blockers !== []) {
                throw new DomainException(
                    "Cannot delete Bus {$busNumber} because it is linked to ".implode(', ', $blockers).'. Mark the bus Inactive instead to preserve history.'
                );
            }

            $bus->delete();
        });

        return $this->actionResponse($request, ['deleted_bus_id' => $bus->id], "Bus {$busNumber} deleted.", 200, route('admin.buses.index'));
    }
}
