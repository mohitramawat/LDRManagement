@extends('layouts.admin')

@section('title', 'Booking Payments - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Booking Payments</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Booking Payments Ledger</h1>
                <p class="text-xs text-slate-500 mt-0.5">All installment receipts, reversals, and replacements (1 payment = 1 booking). Open any booking to record or reverse installments.</p>
            </div>
            <form method="GET" action="{{ route('admin.booking-payments.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Payment/Booking ref, name..."
                       class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <select name="collection_channel" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Channels</option>
                    <option value="office_agency" @selected(request('collection_channel') === 'office_agency')>Office / Agency</option>
                    <option value="direct_owner_driver" @selected(request('collection_channel') === 'direct_owner_driver')>Direct Owner / Driver</option>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($payments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Payment Ref</th>
                                <th class="px-4 py-3 text-left font-semibold">Booking</th>
                                <th class="px-4 py-3 text-left font-semibold">Date</th>
                                <th class="px-4 py-3 text-left font-semibold">Channel</th>
                                <th class="px-4 py-3 text-left font-semibold">Mode / Entry</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($payments as $p)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $p->payment_reference }}</td>
                                    <td class="px-4 py-3">
                                        @if($p->booking)
                                            <a href="{{ route('admin.bookings.show', $p->booking) }}" class="font-bold text-sky-700 hover:underline">{{ $p->booking->booking_reference }}</a>
                                            <div class="text-[11px] text-slate-500">{{ $p->booking->customer_name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $p->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <x-admin.status-badge :variant="$p->collection_channel->value">{{ $p->collection_channel->label() }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $p->payment_mode->label() }}
                                        <span class="text-[11px] text-slate-400">({{ ucfirst($p->entry_type->value) }})</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold {{ (float)$p->amount < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                        ₹{{ number_format((float)$p->amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($payments->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $payments->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No booking payments recorded" description="Record payment installments from any Booking detail page." />
            @endif
        </div>
    </div>
@endsection
