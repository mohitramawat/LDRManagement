<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOtherOfficePaymentRequest;
use App\Models\OtherOffice;
use App\Models\OtherOfficePayment;
use App\Services\OtherOfficeLedgerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtherOfficePaymentController extends Controller
{
    public function __construct(
        private readonly OtherOfficeLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OtherOfficePayment::class);

        $query = OtherOfficePayment::query()
            ->with('otherOffice')
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('other_office_id')) {
            $query->where('other_office_id', (int) $request->input('other_office_id'));
        }

        $payments = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['other_office_payments' => $payments]);
        }

        return view('admin.other-office-payments.index', [
            'otherOfficePayments' => $payments,
            'otherOffices' => OtherOffice::query()->where('is_active', true)->orderBy('office_name')->get(['id', 'office_name']),
            'paymentModes' => BookingPaymentMode::cases(),
            'upiProviders' => UpiProvider::cases(),
        ]);
    }

    public function store(StoreOtherOfficePaymentRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', OtherOfficePayment::class);

        $validated = $request->validated();

        $payment = $this->runService(fn () => $this->ledger->recordPayment(
            (int) $validated['other_office_id'],
            $validated,
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'other_office_payment' => $payment->load('otherOffice'),
            'ledger' => $this->ledger->getLedgerSummary($payment->other_office_id),
        ], 'Other Office payment recorded.', 201);
    }
}
