<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingPaymentMode;
use App\Enums\UpiProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOwnerPaymentRequest;
use App\Models\Bus;
use App\Models\BusOwner;
use App\Models\OwnerPayment;
use App\Models\OwnerVoucher;
use App\Services\OwnerLedgerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OwnerPaymentController extends Controller
{
    public function __construct(
        private readonly OwnerLedgerService $ledger,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OwnerPayment::class);

        $query = OwnerPayment::query()
            ->with(['owner', 'bus', 'ownerVoucher'])
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('owner_id')) {
            $query->where('owner_id', (int) $request->input('owner_id'));
        }
        if ($request->filled('bus_id')) {
            $query->where('bus_id', (int) $request->input('bus_id'));
        }
        if ($request->filled('owner_voucher_id')) {
            $query->where('owner_voucher_id', (int) $request->input('owner_voucher_id'));
        }

        $payments = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['owner_payments' => $payments]);
        }

        return view('admin.owner-payments.index', [
            'ownerPayments' => $payments,
            'buses' => Bus::query()->with('owner')->where('is_active', true)->orderBy('bus_number')->get(),
            'owners' => BusOwner::query()->orderBy('name')->get(['id', 'name']),
            'vouchers' => OwnerVoucher::query()->latest('id')->limit(50)->get(['id', 'voucher_number', 'bus_id']),
            'paymentModes' => BookingPaymentMode::cases(),
            'upiProviders' => UpiProvider::cases(),
        ]);
    }

    public function store(StoreOwnerPaymentRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', OwnerPayment::class);

        $payment = $this->runService(fn () => $this->ledger->recordPayment(
            $request->validated(),
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'owner_payment' => $payment->load(['owner', 'bus', 'ownerVoucher']),
        ], 'Owner payment recorded.', 201);
    }
}
