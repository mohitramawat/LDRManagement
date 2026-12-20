<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SupplyItemCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDailyBusSupplyRequest;
use App\Http\Requests\Admin\UpdateDailyBusSupplyRequest;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\DailyBusSupply;
use App\Models\SupplyItem;
use App\Services\DailyBusSupplyService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DailyBusSupplyController extends Controller
{
    public function __construct(
        private readonly DailyBusSupplyService $supplies,
    ) {}

    public function index(Request $request): JsonResponse|View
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

        $dailySupplies = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['daily_supplies' => $dailySupplies]);
        }

        $selectedDate = $request->filled('issue_date')
            ? date('Y-m-d', strtotime((string) $request->input('issue_date')))
            : now()->format('Y-m-d');

        $masterBuses = Bus::query()
            ->with(['owner', 'currentRoute', 'bookings' => fn ($q) => $q->with('route')->latest('travel_date')->latest('id')->limit(1)])
            ->orderBy('bus_number')
            ->get();

        $buses = $masterBuses->where('is_active', true)->values();

        $supplyItems = SupplyItem::query()->where('is_active', true)->orderBy('id')->get();

        return view('admin.daily-supplies.index', [
            'selectedDate' => $selectedDate,
            'dailySupplies' => $dailySupplies,
            'buses' => $buses,
            'masterBuses' => $masterBuses,
            'owners' => BusOwner::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'supplyItems' => $supplyItems,
            'kitState' => $this->buildKitStateForDate($selectedDate, $buses),
            'pastEntries' => $this->buildPastEntries($buses),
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

    public function kitAction(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', DailyBusSupply::class);

        $validated = $request->validate([
            'issue_date' => ['required', 'date'],
            'action' => ['required', Rule::in(['toggle_item', 'toggle_both', 'all_given', 'reset_day'])],
            'bus_id' => ['required_if:action,toggle_item,toggle_both', 'nullable', 'integer', 'exists:buses,id'],
            'supply_item_code' => ['required_if:action,toggle_item', 'nullable', Rule::enum(SupplyItemCode::class)],
        ]);

        $date = date('Y-m-d', strtotime((string) $validated['issue_date']));
        $actor = $request->user();
        $affectedVouchers = collect();

        $this->runService(function () use ($validated, $date, $actor, &$affectedVouchers): void {
            DB::transaction(function () use ($validated, $date, $actor, &$affectedVouchers): void {
                $action = $validated['action'];

                if ($action === 'toggle_item') {
                    $busId = (int) $validated['bus_id'];
                    $code = (string) $validated['supply_item_code'];
                    $item = SupplyItem::where('code', $code)->firstOrFail();

                    $existing = DailyBusSupply::query()
                        ->where('bus_id', $busId)
                        ->whereDate('issue_date', $date)
                        ->where('supply_item_id', $item->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        $res = $this->supplies->delete($existing->id, $actor);
                        $affectedVouchers = $affectedVouchers->merge($res['affected_finalized_vouchers']);
                    } else {
                        $this->supplies->issue([
                            'bus_id' => $busId,
                            'issue_date' => $date,
                            'supply_item_id' => $item->id,
                            'quantity' => 1,
                        ], $actor);
                    }

                    return;
                }

                if ($action === 'toggle_both') {
                    $busId = (int) $validated['bus_id'];
                    $bedItem = SupplyItem::where('code', SupplyItemCode::BedsheetSet->value)->firstOrFail();
                    $watItem = SupplyItem::where('code', SupplyItemCode::WaterBottleKit->value)->firstOrFail();

                    $bedRow = DailyBusSupply::where('bus_id', $busId)->whereDate('issue_date', $date)->where('supply_item_id', $bedItem->id)->lockForUpdate()->first();
                    $watRow = DailyBusSupply::where('bus_id', $busId)->whereDate('issue_date', $date)->where('supply_item_id', $watItem->id)->lockForUpdate()->first();

                    if ($bedRow && $watRow) {
                        foreach ([$bedRow, $watRow] as $row) {
                            $res = $this->supplies->delete($row->id, $actor);
                            $affectedVouchers = $affectedVouchers->merge($res['affected_finalized_vouchers']);
                        }
                    } else {
                        $missing = [];
                        if (! $bedRow) {
                            $missing[] = SupplyItemCode::BedsheetSet->value;
                        }
                        if (! $watRow) {
                            $missing[] = SupplyItemCode::WaterBottleKit->value;
                        }
                        $this->supplies->issueBatch($busId, $date, $missing, $actor);
                    }

                    return;
                }

                if ($action === 'all_given') {
                    $bedItem = SupplyItem::where('code', SupplyItemCode::BedsheetSet->value)->firstOrFail();
                    $watItem = SupplyItem::where('code', SupplyItemCode::WaterBottleKit->value)->firstOrFail();
                    $activeBusIds = Bus::where('is_active', true)->pluck('id');

                    foreach ($activeBusIds as $busId) {
                        $hasBed = DailyBusSupply::where('bus_id', $busId)->whereDate('issue_date', $date)->where('supply_item_id', $bedItem->id)->exists();
                        $hasWat = DailyBusSupply::where('bus_id', $busId)->whereDate('issue_date', $date)->where('supply_item_id', $watItem->id)->exists();
                        $missing = [];
                        if (! $hasBed) {
                            $missing[] = SupplyItemCode::BedsheetSet->value;
                        }
                        if (! $hasWat) {
                            $missing[] = SupplyItemCode::WaterBottleKit->value;
                        }
                        if ($missing !== []) {
                            $this->supplies->issueBatch((int) $busId, $date, $missing, $actor);
                        }
                    }

                    return;
                }

                if ($action === 'reset_day') {
                    $rows = DailyBusSupply::whereDate('issue_date', $date)->lockForUpdate()->get();
                    foreach ($rows as $row) {
                        $res = $this->supplies->delete($row->id, $actor);
                        $affectedVouchers = $affectedVouchers->merge($res['affected_finalized_vouchers']);
                    }
                }
            });
        });

        $buses = Bus::query()
            ->with(['owner', 'bookings' => fn ($q) => $q->with('route')->latest('travel_date')->latest('id')->limit(1)])
            ->where('is_active', true)
            ->orderBy('bus_number')
            ->get();

        $voucherNumbers = $affectedVouchers->pluck('voucher_number')->unique()->values()->all();

        return $this->actionResponse($request, [
            'kit_state' => $this->buildKitStateForDate($date, $buses),
            'past_entries' => $this->buildPastEntries($buses),
            'affected_finalized_vouchers' => $voucherNumbers,
        ], 'Bus kit entries updated for '.date('d M Y', strtotime($date)).'.');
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

    /**
     * @param  \Illuminate\Support\Collection<int, Bus>  $buses
     * @return array<string, mixed>
     */
    private function buildKitStateForDate(string $date, $buses): array
    {
        $rows = DailyBusSupply::query()
            ->with('supplyItem:id,code')
            ->whereDate('issue_date', $date)
            ->get();

        $byBus = [];
        $latestTs = null;
        foreach ($rows as $row) {
            $code = $row->supplyItem?->code?->value ?? (string) $row->supplyItem?->code;
            $byBus[$row->bus_id][$code] = [
                'id' => $row->id,
                'applied_rate' => (string) $row->applied_rate,
            ];
            if ($latestTs === null || $row->updated_at->gt($latestTs)) {
                $latestTs = $row->updated_at;
            }
        }

        $cards = [];
        $full = 0;
        $bed = 0;
        $wat = 0;
        foreach ($buses as $bus) {
            $b = isset($byBus[$bus->id][SupplyItemCode::BedsheetSet->value]);
            $w = isset($byBus[$bus->id][SupplyItemCode::WaterBottleKit->value]);
            if ($b) {
                $bed++;
            }
            if ($w) {
                $wat++;
            }
            if ($b && $w) {
                $full++;
            }

            $recentRoute = $bus->currentRoute?->route_name ?: $bus->bookings->first()?->route?->route_name;
            $cards[] = [
                'bus_id' => $bus->id,
                'bus_number' => $bus->bus_number,
                'owner_name' => $bus->owner?->name ?? 'N/A',
                'title' => $recentRoute ?: ($bus->owner?->name ? "{$bus->owner->name} Bus" : $bus->bus_number),
                'b' => $b,
                'w' => $w,
                'b_rate' => $byBus[$bus->id][SupplyItemCode::BedsheetSet->value]['applied_rate'] ?? null,
                'w_rate' => $byBus[$bus->id][SupplyItemCode::WaterBottleKit->value]['applied_rate'] ?? null,
            ];
        }

        $total = count($cards);
        $pct = $total > 0 ? (int) round((($bed + $wat) / (2 * $total)) * 100) : 0;

        return [
            'date' => $date,
            'total_buses' => $total,
            'full' => $full,
            'bed' => $bed,
            'wat' => $wat,
            'pct' => $pct,
            'last_stamp' => $latestTs ? $latestTs->format('h:i A') : null,
            'cards' => $cards,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Bus>  $buses
     * @return array<int, array<string, mixed>>
     */
    private function buildPastEntries($buses): array
    {
        $dates = DailyBusSupply::query()
            ->selectRaw('DATE(issue_date) as entry_date')
            ->groupByRaw('DATE(issue_date)')
            ->orderByDesc('entry_date')
            ->limit(10)
            ->pluck('entry_date')
            ->all();

        if ($dates === [] || $buses->isEmpty()) {
            return [];
        }

        $rows = DailyBusSupply::query()
            ->with('supplyItem:id,code')
            ->whereIn(DB::raw('DATE(issue_date)'), $dates)
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $d = $row->issue_date->format('Y-m-d');
            $code = $row->supplyItem?->code?->value ?? (string) $row->supplyItem?->code;
            $map[$d][$row->bus_id][$code] = true;
        }

        $entries = [];
        $totalBuses = $buses->count();
        foreach ($dates as $d) {
            $bCount = 0;
            $wCount = 0;
            $missingLines = [];
            foreach ($buses as $bus) {
                $hasB = ! empty($map[$d][$bus->id][SupplyItemCode::BedsheetSet->value]);
                $hasW = ! empty($map[$d][$bus->id][SupplyItemCode::WaterBottleKit->value]);
                if ($hasB) {
                    $bCount++;
                }
                if ($hasW) {
                    $wCount++;
                }
                $miss = [];
                if (! $hasB) {
                    $miss[] = 'bedsheet';
                }
                if (! $hasW) {
                    $miss[] = 'bottle';
                }
                if ($miss !== []) {
                    $label = $bus->bookings->first()?->route?->route_name ?: $bus->bus_number;
                    $missingLines[] = "{$label} ({$bus->bus_number}): no ".implode(' + ', $miss);
                }
            }

            $entries[] = [
                'date' => $d,
                'formatted_date' => date('j M, D', strtotime($d)),
                'b' => $bCount,
                'w' => $wCount,
                'total' => $totalBuses,
                'missing' => $missingLines,
            ];
        }

        return $entries;
    }
}
