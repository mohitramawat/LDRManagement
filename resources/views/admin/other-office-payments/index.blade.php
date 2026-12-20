@extends('layouts.admin')

@section('title', 'Other Office Payments - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Other Office Payments</span>
@endsection

@section('content')
    <div x-data="{ addModalOpen: false, payMode: 'cash' }" class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Other Office Payments</h1>
                <p class="text-xs text-slate-500 mt-0.5">Office-level partner payments retained independently even if an Other Office booking is deleted.</p>
            </div>
            <button type="button" @click="addModalOpen = true"
                    class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                + Record Office Payment
            </button>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($otherOfficePayments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Payment Ref</th>
                                <th class="px-4 py-3 text-left font-semibold">Date</th>
                                <th class="px-4 py-3 text-left font-semibold">Partner Office</th>
                                <th class="px-4 py-3 text-left font-semibold">Mode</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($otherOfficePayments as $p)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $p->payment_reference }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $p->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 font-semibold text-ldr-navy">{{ $p->office_name_snapshot }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $p->payment_mode->label() }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-700">₹{{ number_format((float)$p->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($otherOfficePayments->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $otherOfficePayments->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No Other Office payments recorded" description="Record partner office settlements independently from Owner Ledger." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Record Other Office Payment">
            <form method="POST" action="{{ route('admin.other-office-payments.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Partner Office <span class="text-rose-500">*</span></label>
                    <select name="other_office_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Other Office</option>
                        @foreach($otherOffices as $office)
                            <option value="{{ $office->id }}">{{ $office->office_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Payment Mode</label>
                    <select name="payment_mode" x-model="payMode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($paymentModes as $mode)
                            <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                        @endforeach
                    </select>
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
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Record Payment</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
