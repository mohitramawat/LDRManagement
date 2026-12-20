<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmCustomerCreditRequest;
use App\Models\Booking;
use App\Models\CustomerCredit;
use App\Services\BookingPaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerCreditController extends Controller
{
    public function __construct(
        private readonly BookingPaymentService $payments,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', CustomerCredit::class);

        $query = CustomerCredit::query()->with('sourceBooking')->latest('credit_date')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term): void {
                $q->where('credit_reference', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('customer_mobile', 'like', "%{$term}%");
            });
        }

        $credits = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['customer_credits' => $credits]);
        }

        return view('admin.customer-credits.index', [
            'customerCredits' => $credits,
        ]);
    }

    public function confirmExcess(ConfirmCustomerCreditRequest $request, Booking $booking): JsonResponse|RedirectResponse
    {
        $this->authorize('confirmExcess', CustomerCredit::class);

        $result = $this->runService(fn () => $this->payments->recordPayment(
            $booking->id,
            $request->validated(),
            $request->user(),
            true,
        ));

        return $this->actionResponse($request, [
            'payment' => $result['payment'],
            'credit' => $result['credit'],
            'summary' => $this->payments->getBookingPaymentSummary($booking->id),
        ], 'Excess payment recorded as unallocated customer credit.', 201);
    }

    public function resolve(Request $request, CustomerCredit $customerCredit): JsonResponse|RedirectResponse
    {
        $this->authorize('resolve', $customerCredit);

        $validated = $request->validate([
            'notes' => ['nullable', 'string'],
        ]);

        $resolved = $this->runService(fn () => $this->payments->resolveCustomerCredit(
            $customerCredit->id,
            $request->user(),
            $validated['notes'] ?? null,
        ));

        return $this->actionResponse($request, ['credit' => $resolved], 'Customer credit resolved.');
    }
}
