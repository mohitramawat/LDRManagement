@extends('layouts.admin')

@section('title', 'Owner Payments - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Owner Payments</span>
@endsection

@section('content')
    @php
        $busMeta = $buses->mapWithKeys(fn ($b) => [
            (string) $b->id => [
                'bus_number' => $b->bus_number,
                'owner_name' => $b->owner?->name ?? 'N/A',
            ],
        ])->all();
    @endphp

    <div x-data="{
        busId: @js((string) old('bus_id', '')),
        payMode: @js(old('payment_mode', 'cash')),
        busMeta: @js($busMeta),
        get selectedBusInfo() {
            return this.busMeta[String(this.busId)] ?? null;
        }
    }" class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <div>
                    <h1 class="text-lg font-extrabold text-ldr-navy">Owner Advance &amp; Settlement Payments</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Record advance money given before a voucher is generated. Leave Voucher empty to auto-deduct from the upcoming voucher for that Bus.</p>
                </div>
            </div>

            <!-- Short Separate Quick Entry Form -->
            <form method="POST" action="{{ route('admin.owner-payments.store') }}" class="pt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bus Number <span class="text-rose-500">*</span></label>
                        <select name="bus_id" x-model="busId" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-ldr-navy bg-white">
                            <option value="">Select Bus Number</option>
                            @foreach($buses as $bus)
                                <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                            @endforeach
                        </select>
                        <div x-show="selectedBusInfo" x-cloak class="mt-1.5 text-[11px] font-bold text-sky-800 bg-sky-50 border border-sky-200 rounded-lg px-2.5 py-1">
                            Owner: <span class="text-ldr-navy" x-text="selectedBusInfo?.owner_name"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Advance / Payment Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="e.g. 10000.00"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-bold text-ldr-navy">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Mode <span class="text-rose-500">*</span></label>
                        <select name="payment_mode" x-model="payMode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm bg-white">
                            @foreach($paymentModes as $mode)
                                <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Collected By / Person Name</label>
                        <input type="text" name="collected_by_name" value="{{ old('collected_by_name') }}" maxlength="120"
                               placeholder="Person who collected money"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>

                    <div x-show="payMode === 'upi'" x-cloak>
                        <label class="block text-xs font-bold text-slate-700 mb-1">UPI Provider</label>
                        <select name="upi_provider" :disabled="payMode !== 'upi'" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm bg-white">
                            <option value="">Select Provider</option>
                            @foreach($upiProviders as $upi)
                                <option value="{{ $upi->value }}">{{ $upi->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Transaction Reference</label>
                        <input type="text" name="transaction_reference" value="{{ old('transaction_reference') }}" maxlength="100"
                               placeholder="Optional UTR / Ref"
                               class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Voucher Link (Optional)</label>
                        <select name="owner_voucher_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm bg-white">
                            <option value="">Auto-Deduct in Upcoming Voucher</option>
                            @foreach($vouchers as $v)
                                <option value="{{ $v->id }}" @selected((string) old('owner_voucher_id') === (string) $v->id)>{{ $v->voucher_number }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-bold">
                            + Record Owner Advance / Payout
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($ownerPayments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Payment Ref</th>
                                <th class="px-4 py-3 text-left font-semibold">Date</th>
                                <th class="px-4 py-3 text-left font-semibold">Bus / Owner</th>
                                <th class="px-4 py-3 text-left font-semibold">Collected By</th>
                                <th class="px-4 py-3 text-left font-semibold">Voucher Link</th>
                                <th class="px-4 py-3 text-left font-semibold">Mode</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($ownerPayments as $p)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $p->payment_reference }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $p->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-ldr-navy">{{ $p->bus_number_snapshot }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $p->owner_name_snapshot }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-700">{{ $p->collected_by_name ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        @if($p->ownerVoucher)
                                            <a href="{{ route('admin.owner-vouchers.show', $p->ownerVoucher) }}" class="text-sky-700 font-semibold hover:underline">{{ $p->ownerVoucher->voucher_number }}</a>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">Upcoming Voucher Advance</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $p->payment_mode->label() }}
                                        @if($p->transaction_reference)
                                            <span class="text-[11px] text-slate-400">&bull; {{ $p->transaction_reference }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-700">₹{{ number_format((float)$p->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($ownerPayments->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $ownerPayments->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No owner payments recorded" description="Record advance or settlement payouts above." />
            @endif
        </div>
    </div>
@endsection
