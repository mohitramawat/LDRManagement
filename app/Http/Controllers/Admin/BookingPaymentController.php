<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReverseBookingPaymentRequest;
use App\Http\Requests\Admin\StoreBookingPaymentRequest;
use App\Http\Requests\Admin\UpdateBookingPaymentRequest;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Services\BookingPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly BookingPaymentService $payments,
    ) {}

    public function allPayments(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', BookingPayment::class);

        $query = BookingPayment::query()
            ->with(['booking.bus', 'booking.route'])
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('collection_channel')) {
            $query->where('collection_channel', (string) $request->input('collection_channel'));
        }
        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', (string) $request->input('payment_mode'));
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('payment_reference', 'like', "%{$term}%")
                    ->orWhereHas('booking', fn ($b) => $b->where('booking_reference', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%"));
            });
        }

        $payments = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['payments' => $payments]);
        }

        return view('admin.booking-payments.index', ['payments' => $payments]);
    }

    public function index(Request $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('view', $booking);

        if ($request->wantsJson()) {
            return response()->json([
                'booking_id' => $booking->id,
                'summary' => $this->payments->getBookingPaymentSummary($booking->id),
                'payments' => $booking->payments()->orderBy('payment_date')->orderBy('id')->get(),
            ]);
        }

        return redirect()->route('admin.bookings.show', $booking);
    }

    public function store(StoreBookingPaymentRequest $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('create', BookingPayment::class);

        $validated = $request->validated();
        $confirmExcessCredit = (bool) ($validated['confirm_excess_credit'] ?? false);

        $result = $this->runService(fn () => $this->payments->recordPayment(
            $booking->id,
            $validated,
            $request->user(),
            $confirmExcessCredit,
        ));

        return $this->actionResponse($request, [
            'payment' => $result['payment'],
            'credit' => $result['credit'],
            'summary' => $this->payments->getBookingPaymentSummary($booking->id),
        ], 'Booking payment recorded.', 201);
    }

    public function update(UpdateBookingPaymentRequest $request, BookingPayment $bookingPayment): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $bookingPayment);

        $updated = $this->runService(fn () => $this->payments->updateDirect(
            $bookingPayment->id,
            $request->validated(),
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'payment' => $updated,
            'summary' => $this->payments->getBookingPaymentSummary($updated->booking_id),
        ], 'Booking payment updated.');
    }

    public function reverse(ReverseBookingPaymentRequest $request, BookingPayment $bookingPayment): JsonResponse|RedirectResponse
    {
        $this->authorize('reverse', $bookingPayment);

        $result = $this->runService(fn () => $this->payments->reverseAndReplace(
            $bookingPayment->id,
            $request->validated(),
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'reversal' => $result['reversal'],
            'replacement' => $result['replacement'],
            'summary' => $this->payments->getBookingPaymentSummary($bookingPayment->booking_id),
        ], 'Booking payment reversed and replaced.', 201);
    }
}
