@extends('layouts.admin')

@section('title', 'Customer Credits - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Customer Credits</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Unallocated Customer Credits</h1>
                <p class="text-xs text-slate-500 mt-0.5">Excess customer payments confirmed by Admin stay unallocated (never auto-allocated to another booking).</p>
            </div>
            <form method="GET" action="{{ route('admin.customer-credits.index') }}" class="flex items-center gap-2">
                <select name="status" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Status</option>
                    <option value="unallocated" @selected(request('status') === 'unallocated')>Unallocated</option>
                    <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($customerCredits->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Credit Ref</th>
                                <th class="px-4 py-3 text-left font-semibold">Customer</th>
                                <th class="px-4 py-3 text-left font-semibold">Source Booking</th>
                                <th class="px-4 py-3 text-left font-semibold">Date</th>
                                <th class="px-4 py-3 text-right font-semibold">Credit Amount</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($customerCredits as $credit)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $credit->credit_reference }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-ldr-navy">{{ $credit->customer_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $credit->customer_mobile }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $credit->source_booking_reference_snapshot }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $credit->credit_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-ldr-navy">₹{{ number_format((float)$credit->credit_amount, 2) }}</td>
                                    <td class="px-4 py-3">
                                        <x-admin.status-badge :variant="$credit->status->value">{{ ucfirst($credit->status->value) }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($credit->status->value === 'unallocated')
                                            <x-admin.confirm-dialog
                                                :action="route('admin.customer-credits.resolve', $credit)"
                                                method="PATCH"
                                                title="Resolve Customer Credit?"
                                                :message="'Mark credit ' . $credit->credit_reference . ' (₹' . number_format((float)$credit->credit_amount, 2) . ') as resolved?'"
                                                buttonText="Mark Resolved"
                                                buttonClass="bg-emerald-600 hover:bg-emerald-700 text-white"
                                                triggerText="Resolve"
                                                triggerClass="text-xs font-semibold text-emerald-700 hover:underline" />
                                        @else
                                            <span class="text-xs text-slate-400">Resolved</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($customerCredits->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $customerCredits->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No customer credits recorded" description="Excess booking payments confirmed by Admin appear here." />
            @endif
        </div>
    </div>
@endsection
