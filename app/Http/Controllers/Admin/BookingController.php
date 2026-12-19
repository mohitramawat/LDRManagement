<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\BookingDeletionLog;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $query = Booking::query()
            ->with(['bus', 'route', 'owner', 'travelAgent', 'otherOffice'])
            ->latest('travel_date')
            ->latest('id');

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

        return response()->json([
            'bookings' => $query->paginate(25),
        ]);
    }

    public function store(StoreBookingRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $booking = $this->runService(fn () => $this->bookings->create($request->validated(), $request->user()));

        return $this->actionResponse($request, [
            'booking' => $booking->load(['bus', 'route', 'seats']),
        ], 'Booking created.', 201);
    }

    public function show(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return response()->json([
            'booking' => $booking->load(['bus', 'route', 'owner', 'travelAgent', 'otherOffice', 'seats', 'payments', 'customerCredits']),
        ]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $booking);

        $updated = $this->runService(fn () => $this->bookings->update($booking->id, $request->validated(), $request->user()));

        return $this->actionResponse($request, [
            'booking' => $updated->load(['bus', 'route', 'seats']),
        ], 'Booking updated.');
    }

    public function destroy(Request $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('permanentDelete', $booking);

        $log = $this->runService(fn () => $this->bookings->permanentDelete($booking->id, $request->user()));

        return $this->actionResponse($request, ['deletion_log' => $log], 'Booking permanently deleted.');
    }

    public function occupiedSeats(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'bus_id' => ['required', 'integer', 'exists:buses,id'],
            'travel_date' => ['required', 'date'],
            'route_id' => ['required', 'integer', 'exists:routes,id'],
        ]);

        return response()->json([
            'occupied_seats' => $this->bookings->getOccupiedSeats(
                (int) $validated['bus_id'],
                (string) $validated['travel_date'],
                (int) $validated['route_id'],
            ),
        ]);
    }

    public function deletionLogs(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Booking::class);

        return response()->json([
            'deletion_logs' => BookingDeletionLog::query()->latest('deleted_at')->paginate(25),
        ]);
    }
}
