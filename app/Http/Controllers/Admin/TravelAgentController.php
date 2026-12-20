<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTravelAgentRequest;
use App\Http\Requests\Admin\UpdateTravelAgentRequest;
use App\Models\TravelAgent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TravelAgentController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', TravelAgent::class);

        $query = TravelAgent::query()->orderBy('name');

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

        $agents = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['travel_agents' => $agents]);
        }

        return view('admin.travel-agents.index', [
            'travelAgents' => $agents,
        ]);
    }

    public function store(StoreTravelAgentRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', TravelAgent::class);

        $agent = TravelAgent::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->actionResponse($request, ['travel_agent' => $agent], 'Travel agent created.', 201);
    }

    public function update(UpdateTravelAgentRequest $request, TravelAgent $travelAgent): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $travelAgent);

        $travelAgent->update($request->validated());

        return $this->actionResponse($request, ['travel_agent' => $travelAgent->fresh()], 'Travel agent updated.');
    }
}
