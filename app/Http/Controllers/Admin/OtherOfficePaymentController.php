<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOtherOfficePaymentRequest;
use App\Models\OtherOfficePayment;
use App\Services\OtherOfficeLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtherOfficePaymentController extends Controller
{
    public function __construct(
        private readonly OtherOfficeLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OtherOfficePayment::class);

        $query = OtherOfficePayment::query()
            ->with('otherOffice')
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('other_office_id')) {
            $query->where('other_office_id', (int) $request->input('other_office_id'));
        }

        return response()->json([
            'other_office_payments' => $query->paginate(25),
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
