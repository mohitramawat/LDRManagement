<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusOwnerRequest;
use App\Http\Requests\Admin\UpdateBusOwnerRequest;
use App\Models\BusOwner;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusOwnerController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', BusOwner::class);

        $query = BusOwner::query()->withCount('buses')->orderBy('name');

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $owners = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['owners' => $owners]);
        }

        return view('admin.bus-owners.index', [
            'owners' => $owners,
        ]);
    }

    public function store(StoreBusOwnerRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', BusOwner::class);

        $owner = BusOwner::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->actionResponse($request, ['owner' => $owner], 'Bus owner created.', 201);
    }

    public function show(Request $request, BusOwner $busOwner): JsonResponse|View
    {
        $this->authorize('view', $busOwner);

        $busOwner->load(['buses' => fn ($q) => $q->orderBy('bus_number')]);

        if ($request->wantsJson()) {
            return response()->json(['owner' => $busOwner]);
        }

        return view('admin.bus-owners.show', ['owner' => $busOwner]);
    }

    public function update(UpdateBusOwnerRequest $request, BusOwner $busOwner): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $busOwner);

        $busOwner->update($request->validated());

        return $this->actionResponse($request, ['owner' => $busOwner->fresh()], 'Bus owner updated.');
    }

    public function destroy(Request $request, BusOwner $busOwner): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $busOwner);

        $ownerName = $busOwner->name;

        $this->runService(function () use ($busOwner, $ownerName): void {
            $blockers = [];

            $busesCount = DB::table('buses')->where('owner_id', $busOwner->id)->count();
            if ($busesCount > 0) {
                $blockers[] = "{$busesCount} bus(es)";
            }

            $bookingsCount = DB::table('bookings')->where('owner_id', $busOwner->id)->count();
            if ($bookingsCount > 0) {
                $blockers[] = "{$bookingsCount} booking(s)";
            }

            $vouchersCount = DB::table('owner_vouchers')->where('owner_id', $busOwner->id)->count();
            if ($vouchersCount > 0) {
                $blockers[] = "{$vouchersCount} voucher(s)";
            }

            $suppliesCount = DB::table('daily_bus_supplies')->where('owner_id', $busOwner->id)->count();
            if ($suppliesCount > 0) {
                $blockers[] = "{$suppliesCount} daily supply entry(ies)";
            }

            $paymentsCount = DB::table('owner_payments')->where('owner_id', $busOwner->id)->count();
            if ($paymentsCount > 0) {
                $blockers[] = "{$paymentsCount} owner payment(s)";
            }

            if ($blockers !== []) {
                throw new DomainException(
                    "Cannot delete Owner {$ownerName} because it is linked to ".implode(', ', $blockers).'. Remove linked records or mark the owner Inactive instead.'
                );
            }

            $busOwner->delete();
        });

        return $this->actionResponse($request, ['deleted_owner_id' => $busOwner->id], "Bus owner {$ownerName} deleted.", 200, route('admin.bus-owners.index'));
    }
}
