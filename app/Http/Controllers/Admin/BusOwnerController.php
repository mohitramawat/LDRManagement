<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusOwnerRequest;
use App\Http\Requests\Admin\UpdateBusOwnerRequest;
use App\Models\BusOwner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
}
