<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusOwnerRequest;
use App\Http\Requests\Admin\UpdateBusOwnerRequest;
use App\Models\BusOwner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusOwnerController extends Controller
{
    public function index(Request $request): JsonResponse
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

        return response()->json([
            'owners' => $query->paginate(25),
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

    public function show(BusOwner $busOwner): JsonResponse
    {
        $this->authorize('view', $busOwner);

        return response()->json([
            'owner' => $busOwner->load(['buses' => fn ($q) => $q->orderBy('bus_number')]),
        ]);
    }

    public function update(UpdateBusOwnerRequest $request, BusOwner $busOwner): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $busOwner);

        $busOwner->update($request->validated());

        return $this->actionResponse($request, ['owner' => $busOwner->fresh()], 'Bus owner updated.');
    }
}
