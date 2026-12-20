@extends('layouts.admin')

@section('title', 'Other Office Ledger - ' . $otherOffice->office_name)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.other-office-ledgers.index') }}" class="hover:text-ldr-navy">Other Office Ledger</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $otherOffice->office_name }}</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-lg font-extrabold text-ldr-navy">{{ $otherOffice->office_name }}</h1>
                        <x-admin.status-badge :variant="$otherOffice->is_settled ? 'settled' : 'not_settled'">
                            {{ $otherOffice->is_settled ? 'Manually Settled' : 'Open' }}
                        </x-admin.status-badge>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Manual settlement indicator is strictly separate from Payable / Paid / Remaining / Credit calculations.</p>
                </div>

                <form method="POST" action="{{ route('admin.other-offices.toggle-settled', $otherOffice) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_settled" value="{{ $otherOffice->is_settled ? '0' : '1' }}">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $otherOffice->is_settled ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                        {{ $otherOffice->is_settled ? 'Mark as Open (Not Settled)' : 'Mark Manually Settled' }}
                    </button>
                </form>
            </div>

            <form method="GET" action="{{ route('admin.other-office-ledgers.show', $otherOffice) }}" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter Dates</button>
                @if($fromDate || $toDate)
                    <a href="{{ route('admin.other-office-ledgers.show', $otherOffice) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <x-admin.stat-card label="Other Office Payable (90%)" :value="'₹'.number_format((float)$ledger['payable'], 2)" subtext="From Other Office bookings" tone="amber" icon-name="apartment" />
            <x-admin.stat-card label="Total Paid" :value="'₹'.number_format((float)$ledger['paid'], 2)" subtext="Office-level payments" tone="emerald" icon-name="check_circle" />
            <x-admin.stat-card label="Remaining Payable" :value="'₹'.number_format((float)$ledger['remaining'], 2)" subtext="max(Payable − Paid, 0)" tone="rose" icon-name="pending_actions" />
            <x-admin.stat-card label="Same-Office Credit" :value="'₹'.number_format((float)$ledger['credit'], 2)" subtext="max(Paid − Payable, 0)" tone="blue" icon-name="savings" />
        </div>

        <!-- Booking-Wise Breakdown -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-ldr-navy">Other Office Bookings ({{ $officeBookings->total() }})</h2>
            </div>
            @if($officeBookings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Travel Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Passenger &amp; Route</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Gross Fare</th>
                                <th class="px-4 py-2.5 text-right font-semibold">SLDR (10%)</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Office Share (90%)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($officeBookings as $b)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-sky-700"><a href="{{ route('admin.bookings.show', $b) }}" class="hover:underline">{{ $b->booking_reference }}</a></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $b->travel_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ldr-navy">{{ $b->customer_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $b->route_name_snapshot }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">₹{{ number_format((float)$b->total_fare, 2) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700">₹{{ number_format((float)$b->ldr_commission_amount, 2) }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-ldr-navy">₹{{ number_format((float)$b->other_office_share_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($officeBookings->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $officeBookings->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No Other Office bookings in this range" description="Other Office bookings (bus_id = NULL) appear here cleanly isolated from Owner Ledger." />
            @endif
        </div>

        <!-- Payment History -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ldr-navy">Payment History ({{ $officePayments->count() }})</h2>
                <a href="{{ route('admin.other-office-payments.index', ['other_office_id' => $otherOffice->id]) }}" class="text-xs font-semibold text-sky-600">+ Record Payment</a>
            </div>
            @if($officePayments->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach($officePayments as $p)
                        <div class="px-5 py-3 flex items-center justify-between text-xs sm:text-sm">
                            <div>
                                <div class="font-bold text-ldr-navy">{{ $p->payment_reference }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $p->payment_date->format('d M Y') }} &bull; {{ $p->payment_mode->label() }}
                                    @if($p->transaction_reference) &bull; {{ $p->transaction_reference }} @endif
                                </div>
                            </div>
                            <div class="font-bold text-emerald-700">₹{{ number_format((float)$p->amount, 2) }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-admin.empty-state title="No payments recorded for this office" description="Payments remain anchored to this office even if bookings are deleted." />
            @endif
        </div>
    </div>
@endsection
