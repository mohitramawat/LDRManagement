<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReverseBookingPaymentRequest;
use App\Http\Requests\Admin\StoreBookingPaymentRequest;
use App\Http\Requests\Admin\UpdateBookingPaymentRequest;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Services\BookingPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly BookingPaymentService $payments,
    ) {}

    public function index(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return response()->json([
            'booking_id' => $booking->id,
            'summary' => $this->payments->getBookingPaymentSummary($booking->id),
            'payments' => $booking->payments()->orderBy('payment_date')->orderBy('id')->get(),
        ]);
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
