@extends('layouts.admin')

@section('title', 'Booking ' . $booking->booking_reference)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.bookings.index') }}" class="hover:text-ldr-navy">Bookings</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $booking->booking_reference }}</span>
@endsection

@section('content')
    <div x-data="{
        paymentModalOpen: false,
        payMode: 'cash',
        reverseModalOpen: false,
        reverseTarget: { id: null, ref: '', amount: '', channel: 'office_agency' },
        reverseMode: 'cash',
        openReverse(p) {
            this.reverseTarget = { id: p.id, ref: p.payment_reference, amount: p.amount, channel: p.collection_channel };
            this.reverseMode = p.payment_mode;
            this.reverseModalOpen = true;
        }
    }" class="space-y-4">

        <!-- Header Card -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                @php
                    $remAmt = (float) $paymentSummary['remaining_outstanding'];
                    $recAmt = (float) $paymentSummary['total_received'];
                    $bookingPayBadge = $remAmt <= 0.009 ? 'Paid' : ($recAmt > 0.009 ? 'Partial' : 'Due');
                    $bookingPayVariant = $bookingPayBadge === 'Paid' ? 'emerald' : ($bookingPayBadge === 'Partial' ? 'amber' : 'rose');
                @endphp
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-extrabold text-ldr-navy">{{ $booking->booking_reference }}</h1>
                    <x-admin.status-badge :variant="$booking->booking_type->value">
                        {{ $booking->booking_type->label() }}@if($booking->online_platform_name) ({{ $booking->online_platform_name }})@endif
                    </x-admin.status-badge>
                    <x-admin.status-badge :variant="$bookingPayVariant">{{ $bookingPayBadge }}</x-admin.status-badge>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Travel Date: <strong class="text-ldr-navy">{{ $booking->travel_date->format('d M Y') }}</strong>
                    &bull; Bus: <strong class="text-ldr-navy">{{ $booking->bus_number_snapshot ?? 'External (' . ($booking->other_office_name_snapshot ?? 'Other Office') . ')' }}</strong>
                    &bull; Route: <strong class="text-ldr-navy">{{ $booking->route_name_snapshot }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.bookings.edit', $booking) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-ldr-navy hover:bg-slate-50">
                    Edit Booking
                </a>
                <button type="button" @click="paymentModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">
                    + Record Payment
                </button>
                <x-admin.confirm-dialog
                    :action="route('admin.bookings.destroy', $booking)"
                    method="DELETE"
                    title="Cancel & Permanently Delete Booking?"
                    :message="'This cancels and permanently deletes ' . $booking->booking_reference . ' along with its seats, payments, and removes it from any linked Owner Voucher automatically.'"
                    buttonText="Cancel & Delete Permanently"
                    triggerText="Cancel / Delete Booking"
                    triggerClass="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 text-xs font-semibold" />
            </div>
        </div>

        <!-- Passenger + Financial Snapshots -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-ldr-navy">Passenger &amp; Seats</h2>
                <div class="text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Customer Name</span><span class="font-bold text-ldr-navy">{{ $booking->customer_name }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Mobile</span><span class="font-bold text-ldr-navy">{{ $booking->customer_mobile }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Number of Seats</span><span class="font-bold text-ldr-navy">{{ $booking->number_of_seats }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Allocation</span><span class="font-semibold text-sky-800">{{ $booking->seat_numbers_summary }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Fare / Rate</span><span class="font-bold text-ldr-navy">₹{{ number_format((float)$booking->fare_per_seat, 2) }}</span></div>
                </div>
                <div class="pt-2 border-t border-slate-100 flex flex-wrap gap-1.5">
                    @foreach($booking->seats as $seat)
                        <span class="px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-xs font-bold text-ldr-navy">{{ $seat->seat_number }}</span>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-2.5">
                <h2 class="text-sm font-bold text-ldr-navy">Backend Financial Snapshot</h2>
                <div class="text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Total Fare</span><span class="font-extrabold text-ldr-navy">₹{{ number_format((float)$booking->total_fare, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">SLDR Commission ({{ number_format((float)$booking->ldr_commission_rate, 2) }}%)</span><span class="font-bold text-emerald-700">₹{{ number_format((float)$booking->ldr_commission_amount, 2) }}</span></div>
                    @if($booking->booking_type->value === 'online_platform')
                        <div class="flex justify-between"><span class="text-slate-500">Platform Fee — {{ $booking->online_platform_name }} ({{ number_format((float)$booking->platform_commission_rate, 2) }}%)</span><span class="font-bold text-indigo-700">₹{{ number_format((float)$booking->platform_commission_amount, 2) }}</span></div>
                    @else
                        <div class="flex justify-between"><span class="text-slate-500">Agent Commission ({{ number_format((float)$booking->agent_commission_rate, 2) }}%)</span><span class="font-bold text-blue-700">₹{{ number_format((float)$booking->agent_commission_amount, 2) }}</span></div>
                    @endif
                    @if($booking->booking_type->value === 'agent')
                        <div class="flex justify-between"><span class="text-slate-500">Net From Agent (Fare &minus; Agent Cut)</span><span class="font-semibold text-ldr-navy">₹{{ number_format((float)$booking->total_fare - (float)$booking->agent_commission_amount, 2) }}</span></div>
                    @endif
                    @if($booking->booking_type->value === 'other_office')
                        <div class="flex justify-between"><span class="text-slate-500">Other Office Share ({{ $booking->otherOffice?->office_name }})</span><span class="font-bold text-amber-700">₹{{ number_format((float)$booking->other_office_share_amount, 2) }}</span></div>
                    @else
                        <div class="flex justify-between"><span class="text-slate-500">Owner Share ({{ $booking->owner_name_snapshot }})</span><span class="font-bold text-ldr-navy">₹{{ number_format((float)$booking->owner_payable_before_supplies, 2) }}</span></div>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-2.5">
                <h2 class="text-sm font-bold text-ldr-navy">Payment Summary</h2>
                <div class="text-xs space-y-1.5">
                    <div class="flex justify-between"><span class="text-slate-500">Total Received</span><span class="font-bold text-emerald-700">₹{{ number_format((float)$paymentSummary['total_received'], 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Office / Agency</span><span class="font-semibold text-ldr-navy">₹{{ number_format((float)$paymentSummary['office_collection'], 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Direct Owner / Driver</span><span class="font-semibold text-ldr-navy">₹{{ number_format((float)$paymentSummary['direct_owner_receipts'], 2) }}</span></div>
                    <div class="pt-2 border-t border-slate-100 flex justify-between text-sm">
                        <span class="font-bold text-slate-600">Remaining Outstanding</span>
                        <span class="font-extrabold {{ (float)$paymentSummary['remaining_outstanding'] > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                            ₹{{ number_format((float)$paymentSummary['remaining_outstanding'], 2) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Installments Table -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ldr-navy">Payment Installments &amp; Corrections</h2>
                <button type="button" @click="paymentModalOpen = true" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">+ Add Installment</button>
            </div>

            @if($booking->payments->isNotEmpty())
                @php
                    $reversedPaymentIds = $booking->payments->pluck('reversed_payment_id')->filter()->all();
                @endphp
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Entry</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Mode / Channel / Details</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($booking->payments as $p)
                                @php $isSuperseded = in_array($p->id, $reversedPaymentIds, true); @endphp
                                <tr class="hover:bg-sky-50/40 {{ $isSuperseded ? 'opacity-70 bg-slate-50/50' : '' }}">
                                    <td class="px-4 py-3 font-bold text-ldr-navy whitespace-nowrap">
                                        {{ $p->payment_reference }}
                                        @if($p->original_payment_reference_snapshot)
                                            <div class="text-[10px] font-normal text-slate-400">Orig: {{ $p->original_payment_reference_snapshot }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $p->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-admin.status-badge :variant="$p->entry_type->value">{{ ucfirst($p->entry_type->value) }}</x-admin.status-badge>
                                        @if($isSuperseded)
                                            <span class="ml-1 inline-block px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-[10px] font-bold">Reversed</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        <div>
                                            {{ $p->payment_mode->label() }}
                                            @if($p->upi_provider)
                                                ({{ $p->upi_provider->label() }})
                                            @endif
                                            &bull; {{ $p->collection_channel->label() }}
                                        </div>
                                        @if($p->transaction_reference)
                                            <div class="text-[11px] text-slate-400">Ref: {{ $p->transaction_reference }}</div>
                                        @endif
                                        @if($p->correction_reason)
                                            <div class="text-[11px] text-amber-700">Reason: {{ $p->correction_reason }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold whitespace-nowrap {{ (float)$p->amount < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                        ₹{{ number_format((float)$p->amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if((float)$p->amount > 0 && ! $isSuperseded)
                                            <button type="button"
                                                    data-item="{{ json_encode(['id' => $p->id, 'payment_reference' => $p->payment_reference, 'amount' => $p->amount, 'payment_mode' => $p->payment_mode->value, 'collection_channel' => $p->collection_channel->value]) }}"
                                                    @click="openReverse(JSON.parse($el.dataset.item))"
                                                    class="text-xs font-semibold text-amber-700 hover:underline">
                                                Reverse &amp; Replace
                                            </button>
                                        @elseif($isSuperseded)
                                            <span class="text-[11px] text-slate-400 font-medium">Superseded</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No payments recorded yet" description="Record the first payment installment for this booking." />
            @endif
        </div>

        @if($booking->customerCredits->isNotEmpty())
            <div class="rounded-2xl bg-amber-50/70 border border-amber-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-amber-200/80 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-amber-950">Unallocated Customer Credits on This Booking</h2>
                        <p class="text-[11px] text-amber-800">Admin-confirmed excess payments (not auto-applied to other bookings).</p>
                    </div>
                    <a href="{{ route('admin.customer-credits.index') }}" class="text-xs font-semibold text-amber-900 hover:underline">All Credits &rarr;</a>
                </div>
                <div class="divide-y divide-amber-200/60">
                    @foreach($booking->customerCredits as $credit)
                        <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm">
                            <div>
                                <span class="font-bold text-ldr-navy">{{ $credit->credit_reference }}</span>
                                <span class="text-slate-600 ml-2">{{ $credit->credit_date->format('d M Y') }} &bull; {{ $credit->payment_mode->label() }}</span>
                                <x-admin.status-badge class="ml-2" :variant="$credit->status->value">{{ ucfirst($credit->status->value) }}</x-admin.status-badge>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-extrabold text-ldr-navy">₹{{ number_format((float)$credit->credit_amount, 2) }}</span>
                                @if($credit->status->value === 'unallocated')
                                    <x-admin.confirm-dialog
                                        :action="route('admin.customer-credits.resolve', $credit)"
                                        method="PATCH"
                                        title="Resolve Customer Credit?"
                                        :message="'Mark credit ' . $credit->credit_reference . ' (₹' . number_format((float)$credit->credit_amount, 2) . ') as resolved?'"
                                        buttonText="Mark Resolved"
                                        buttonClass="bg-emerald-600 hover:bg-emerald-700 text-white"
                                        triggerText="Resolve"
                                        triggerClass="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700" />
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Record Installment Modal -->
        <x-admin.modal name="paymentModalOpen" title="Record Payment Installment">
            <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ $paymentSummary['remaining_outstanding'] }}" required
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mode</label>
                        <select name="payment_mode" x-model="payMode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($paymentModes as $mode)
                                <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Collection Channel</label>
                        <select name="collection_channel" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($collectionChannels as $ch)
                                <option value="{{ $ch->value }}">{{ $ch->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div x-show="payMode === 'upi'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">UPI Provider</label>
                    <select name="upi_provider" :disabled="payMode !== 'upi'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Provider</option>
                        @foreach($upiProviders as $upi)
                            <option value="{{ $upi->value }}">{{ $upi->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Transaction Reference</label>
                    <input type="text" name="transaction_reference" maxlength="100" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-amber-800 bg-amber-50 p-2.5 rounded-xl border border-amber-200 w-full">
                    <input type="hidden" name="confirm_excess_credit" value="0">
                    <input type="checkbox" name="confirm_excess_credit" value="1" class="rounded border-amber-400">
                    <span>Admin confirmation: record any excess payment above Remaining Balance as Unallocated Customer Credit</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="paymentModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Record Payment</button>
                </div>
            </form>
        </x-admin.modal>

        <!-- Reverse & Replace Modal -->
        <x-admin.modal name="reverseModalOpen" title="Reverse & Replace Payment">
            <form method="POST" :action="'{{ url('/admin/booking-payments') }}/' + reverseTarget.id + '/reverse'" class="space-y-3">
                @csrf
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                    Superseding <strong x-text="reverseTarget.ref"></strong> (₹<span x-text="reverseTarget.amount"></span>) inside a single transaction.
                </div>
                <input type="hidden" name="collection_channel" :value="reverseTarget.channel">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Replacement Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" name="new_amount" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date</label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Replacement Mode</label>
                    <select name="payment_mode" x-model="reverseMode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($paymentModes as $mode)
                            <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="reverseMode === 'upi'" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1">UPI Provider</label>
                    <select name="upi_provider" :disabled="reverseMode !== 'upi'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Provider</option>
                        @foreach($upiProviders as $upi)
                            <option value="{{ $upi->value }}">{{ $upi->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Correction Reason <span class="text-rose-500">*</span></label>
                    <input type="text" name="correction_reason" required maxlength="255" placeholder="e.g. Wrong amount entered" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="reverseModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Reverse &amp; Replace</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
