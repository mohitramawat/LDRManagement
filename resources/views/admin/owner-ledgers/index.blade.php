@extends('layouts.admin')

@section('title', 'Owner Ledger - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Owner Ledger</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Bus Owner Ledgers</h1>
                <p class="text-xs text-slate-500 mt-0.5">Direct Office, Agent &amp; Online Platform bookings only (Other Office transactions strictly excluded). Prior unpaid finalized vouchers display separately.</p>
            </div>
            <form method="GET" action="{{ route('admin.owner-ledgers.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search owner..."
                       class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <select name="bus_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Buses</option>
                    @foreach($buses as $b)
                        <option value="{{ $b->id }}" @selected((string)$busId === (string)$b->id)>{{ $b->bus_number }}</option>
                    @endforeach
                </select>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Apply</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if(count($ownerLedgers) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Owner</th>
                                <th class="px-4 py-3 text-right font-semibold">Gross Fare</th>
                                <th class="px-4 py-3 text-right font-semibold">Deductions (Comm.)</th>
                                <th class="px-4 py-3 text-right font-semibold">Net Owner</th>
                                <th class="px-4 py-3 text-right font-semibold">Supplies</th>
                                <th class="px-4 py-3 text-right font-semibold">Direct Receipts</th>
                                <th class="px-4 py-3 text-right font-semibold">Paid</th>
                                <th class="px-4 py-3 text-right font-semibold">Remaining</th>
                                <th class="px-4 py-3 text-right font-semibold">Prior Unpaid Vouchers</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($ownerLedgers as $row)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy whitespace-nowrap">
                                        <a href="{{ route('admin.owner-ledgers.show', $row['owner_id']) }}" class="text-sky-700 hover:underline">{{ $row['owner_name'] }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">₹{{ number_format((float)$row['gross_fare'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-slate-600 whitespace-nowrap">
                                        SLDR: ₹{{ number_format((float)$row['ldr_commission'], 2) }}
                                        @if((float)$row['agent_commission'] > 0)
                                            <div class="text-[10px] text-blue-600">Agent: ₹{{ number_format((float)$row['agent_commission'], 2) }}</div>
                                        @endif
                                        @if((float)($row['platform_commission'] ?? 0) > 0)
                                            <div class="text-[10px] text-indigo-700 font-semibold">Platform: ₹{{ number_format((float)$row['platform_commission'], 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">₹{{ number_format((float)$row['net_owner_payable'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-rose-700 whitespace-nowrap">₹{{ number_format((float)$row['actual_supplies_deductions'], 2) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">₹{{ number_format((float)$row['direct_owner_receipts'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700 whitespace-nowrap">₹{{ number_format((float)$row['earlier_owner_payments'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold text-ldr-navy whitespace-nowrap">
                                        ₹{{ number_format((float)$row['remaining_payable'], 2) }}
                                        @if((float)$row['agency_commission_receivable'] > 0)
                                            <div class="text-[10px] text-amber-700">Comm. Due: ₹{{ number_format((float)$row['agency_commission_receivable'], 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-amber-700 font-semibold whitespace-nowrap">₹{{ number_format((float)$row['prior_unpaid_voucher_balance'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No Bus Owners matched" description="Add Bus Owners or clear your search filter to view Owner Ledger balances." />
            @endif
        </div>
    </div>
@endsection
