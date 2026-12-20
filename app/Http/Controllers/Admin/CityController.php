<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCityRequest;
use App\Http\Requests\Admin\UpdateCityRequest;
use App\Models\City;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', City::class);

        $query = City::query()->orderBy('name');

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$term}%");
        }

        $cities = $query->paginate($request->wantsJson() ? 100 : 25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'cities' => $cities,
            ]);
        }

        return view('admin.cities.index', [
            'cities' => $cities,
            'activeCount' => City::where('is_active', true)->count(),
            'totalCount' => City::count(),
        ]);
    }

    public function store(StoreCityRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', City::class);

        $validated = $request->validated();
        $city = City::create([
            'name' => trim((string) $validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->actionResponse($request, ['city' => $city], 'City added to master list.', 201);
    }

    public function update(UpdateCityRequest $request, City $city): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $city);

        $validated = $request->validated();
        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
        }

        $city->update($validated);

        return $this->actionResponse($request, ['city' => $city->fresh()], 'City updated.');
    }
}
