<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDailyBusSupplyRequest;
use App\Http\Requests\Admin\UpdateDailyBusSupplyRequest;
use App\Models\DailyBusSupply;
use App\Services\DailyBusSupplyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DailyBusSupplyController extends Controller
{
    public function __construct(
        private readonly DailyBusSupplyService $supplies,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DailyBusSupply::class);

        $query = DailyBusSupply::query()->with(['bus', 'supplyItem'])->latest('issue_date')->latest('id');

        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', (string) $request->input('to_date'));
        }

        return response()->json([
            'daily_supplies' => $query->paginate(25),
        ]);
    }

    public function store(StoreDailyBusSupplyRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', DailyBusSupply::class);

        $supply = $this->runService(fn () => $this->supplies->issue($request->validated(), $request->user()));

        return $this->actionResponse($request, [
            'daily_supply' => $supply->load(['bus', 'supplyItem']),
        ], 'Daily bus supply recorded.', 201);
    }

    public function update(UpdateDailyBusSupplyRequest $request, DailyBusSupply $dailyBusSupply): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $dailyBusSupply);

        $result = $this->runService(fn () => $this->supplies->update(
            $dailyBusSupply->id,
            $request->validated(),
            $request->user(),
        ));

        return $this->actionResponse($request, $result, 'Daily bus supply updated.');
    }

    public function destroy(Request $request, DailyBusSupply $dailyBusSupply): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $dailyBusSupply);

        $result = $this->runService(fn () => $this->supplies->delete($dailyBusSupply->id, $request->user()));

        return $this->actionResponse($request, $result, 'Daily bus supply deleted.');
    }
}
