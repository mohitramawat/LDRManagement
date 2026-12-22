<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingCollectionChannel;
use App\Enums\BookingPaymentMode;
use App\Enums\BookingType;
use App\Enums\UpiProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\BookingDeletionLog;
use App\Models\Bus;
use App\Models\City;
use App\Models\OtherOffice;
use App\Models\TravelAgent;
use App\Services\BookingPaymentService;
use App\Services\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingPaymentService $payments,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', Booking::class);

        $query = Booking::query()
            ->with(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'payments'])
            ->latest('travel_date')
            ->latest('id');

        $channel = (string) $request->input('channel', '');
        if ($channel === 'online') {
            $query->where('booking_type', BookingType::OnlinePlatform->value);
        } elseif ($channel === 'offline') {
            $query->where('booking_type', '!=', BookingType::OnlinePlatform->value);
        }
        if ($request->filled('booking_type')) {
            $query->where('booking_type', (string) $request->input('booking_type'));
        }
        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('travel_date', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('travel_date', '<=', (string) $request->input('to_date'));
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('booking_reference', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_mobile', 'like', "%{$term}%");
            });
        }

        $bookings = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['bookings' => $bookings]);
        }

        $onlineCount = Booking::query()->where('booking_type', BookingType::OnlinePlatform->value)->count();
        $totalCount = Booking::query()->count();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'buses' => Bus::query()->orderBy('bus_number')->get(['id', 'bus_number']),
            'bookingTypes' => BookingType::cases(),
            'channel' => in_array($channel, ['offline', 'online'], true) ? $channel : '',
            'channelCounts' => [
                'all' => $totalCount,
                'online' => $onlineCount,
                'offline' => max(0, $totalCount - $onlineCount),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Booking::class);

        return view('admin.bookings.create', [
            ...$this->bookingFormOptions(),
            'paymentModes' => BookingPaymentMode::cases(),
            'upiProviders' => UpiProvider::cases(),
        ]);
    }

    public function store(StoreBookingRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $booking = $this->runService(fn () => $this->bookings->create($request->validated(), $request->user()));

        return $this->actionResponse($request, [
            'booking' => $booking->load(['bus', 'route', 'seats']),
        ], 'Booking created.', 201, route('admin.bookings.show', $booking));
    }

    public function show(Request $request, Booking $booking): JsonResponse|View
    {
        $this->authorize('view', $booking);

        $booking->load(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats', 'payments', 'customerCredits']);
        $paymentSummary = $this->payments->getBookingPaymentSummary($booking->id);

        if ($request->wantsJson()) {
            return response()->json(['booking' => $booking]);
        }

        return view('admin.bookings.show', [
            'booking' => $booking,
            'paymentSummary' => $paymentSummary,
            'paymentModes' => BookingPaymentMode::cases(),
            'upiProviders' => UpiProvider::cases(),
            'collectionChannels' => BookingCollectionChannel::cases(),
        ]);
    }

    public function edit(Request $request, Booking $booking): View
    {
        $this->authorize('update', $booking);

        $booking->load(['bus', 'route', 'seats']);
        $options = $this->bookingFormOptions();
        $fromCity = $options['cities']->first(fn (City $c) => mb_strtolower(trim($c->name)) === mb_strtolower(trim((string) $booking->route?->origin_city)));
        $toCity = $options['cities']->first(fn (City $c) => mb_strtolower(trim($c->name)) === mb_strtolower(trim((string) $booking->route?->destination_city)));

        return view('admin.bookings.edit', [
            'booking' => $booking,
            'selectedFromCityId' => $fromCity?->id,
            'selectedToCityId' => $toCity?->id,
            ...$options,
        ]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $booking);

        $updated = $this->runService(fn () => $this->bookings->update($booking->id, $request->validated(), $request->user()));

        return $this->actionResponse($request, [
            'booking' => $updated->load(['bus', 'route', 'seats']),
        ], 'Booking updated.', 200, route('admin.bookings.show', $updated));
    }

    public function destroy(Request $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('permanentDelete', $booking);

        $log = $this->runService(fn () => $this->bookings->permanentDelete($booking->id, $request->user()));

        return $this->actionResponse($request, ['deletion_log' => $log], 'Booking permanently deleted.', 200, route('admin.bookings.index'));
    }

    public function occupiedSeats(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'bus_id' => ['nullable', 'integer', 'exists:buses,id'],
            'other_office_id' => ['nullable', 'integer', 'exists:other_offices,id'],
            'travel_date' => ['required', 'date'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'from_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'to_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'origin_city' => ['nullable', 'string', 'max:80'],
            'destination_city' => ['nullable', 'string', 'max:80'],
        ]);

        $routeId = isset($validated['route_id']) ? (int) $validated['route_id'] : null;

        if ($routeId === null && isset($validated['from_city_id'], $validated['to_city_id'])) {
            $from = City::find((int) $validated['from_city_id']);
            $to = City::find((int) $validated['to_city_id']);
            if ($from && $to) {
                $route = \App\Models\Route::query()
                    ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower(trim($from->name))])
                    ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower(trim($to->name))])
                    ->first();
                $routeId = $route?->id;
            }
        } elseif ($routeId === null && ! empty($validated['origin_city']) && ! empty($validated['destination_city'])) {
            $route = \App\Models\Route::query()
                ->whereRaw('LOWER(TRIM(origin_city)) = ?', [mb_strtolower(trim((string) $validated['origin_city']))])
                ->whereRaw('LOWER(TRIM(destination_city)) = ?', [mb_strtolower(trim((string) $validated['destination_city']))])
                ->first();
            $routeId = $route?->id;
        }

        if ($routeId === null) {
            return response()->json(['occupied_seats' => []]);
        }

        return response()->json([
            'occupied_seats' => $this->bookings->getOccupiedSeats(
                isset($validated['bus_id']) ? (int) $validated['bus_id'] : null,
                (string) $validated['travel_date'],
                $routeId,
                isset($validated['other_office_id']) ? (int) $validated['other_office_id'] : null,
            ),
        ]);
    }

    public function deletionLogs(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', Booking::class);

        $logs = BookingDeletionLog::query()->with('deletedBy')->latest('deleted_at')->paginate(25);

        if ($request->wantsJson()) {
            return response()->json(['deletion_logs' => $logs]);
        }

        return view('admin.bookings.deletion-logs', ['deletionLogs' => $logs]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingFormOptions(): array
    {
        return [
            'buses' => Bus::query()
                ->with(['owner', 'currentRoute', 'bookings' => fn ($q) => $q->with('route')->latest('travel_date')->latest('id')->limit(1)])
                ->where('is_active', true)
                ->orderBy('bus_number')
                ->get(),
            'cities' => City::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'travelAgents' => TravelAgent::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'otherOffices' => OtherOffice::query()->where('is_active', true)->orderBy('office_name')->get(['id', 'office_name']),
            'bookingTypes' => BookingType::cases(),
            'onlinePlatforms' => Booking::ONLINE_PLATFORMS,
        ];
    }
}
