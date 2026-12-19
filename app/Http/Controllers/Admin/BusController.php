<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusRequest;
use App\Http\Requests\Admin\UpdateBusRequest;
use App\Models\Bus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BusController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Bus::class);

        $query = Bus::query()->with('owner')->orderBy('bus_number');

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

        return response()->json([
            'buses' => $query->paginate(25),
        ]);
    }

    public function store(StoreBusRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Bus::class);

        $bus = Bus::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ])->load('owner');

        return $this->actionResponse($request, ['bus' => $bus], 'Bus created.', 201);
    }

    public function show(Bus $bus): JsonResponse
    {
        $this->authorize('view', $bus);

        return response()->json([
            'bus' => $bus->load('owner'),
        ]);
    }

    public function update(UpdateBusRequest $request, Bus $bus): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $bus);

        $bus->update($request->validated());

        return $this->actionResponse($request, ['bus' => $bus->fresh()->load('owner')], 'Bus updated.');
    }
}
