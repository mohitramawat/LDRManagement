@extends('layouts.admin')

@section('title', 'Owner Ledger - ' . $owner->name)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.owner-ledgers.index') }}" class="hover:text-ldr-navy">Owner Ledger</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $owner->name }}</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-lg font-extrabold text-ldr-navy">{{ $owner->name }} — Ledger Summary</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Owned buses: {{ $owner->buses->pluck('bus_number')->implode(', ') ?: 'None' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.owner-vouchers.index', ['owner_id' => $owner->id]) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-ldr-navy">Vouchers</a>
                    <a href="{{ route('admin.owner-payments.index', ['owner_id' => $owner->id]) }}" class="px-3.5 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Owner Payments</a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.owner-ledgers.show', $owner) }}" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                <select name="bus_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Owner Buses</option>
                    @foreach($owner->buses as $b)
                        <option value="{{ $b->id }}" @selected((string)$busId === (string)$b->id)>{{ $b->bus_number }}</option>
                    @endforeach
                </select>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter Ledger</button>
                @if($busId || $fromDate || $toDate)
                    <a href="{{ route('admin.owner-ledgers.show', $owner) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Reset</a>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-admin.stat-card label="Net Owner Payable (Before Supplies)" :value="'₹'.number_format((float)$ledger['net_owner_payable'], 2)"
                               :subtext="'Gross ₹'.number_format((float)$ledger['gross_fare'], 2).' • SLDR ₹'.number_format((float)$ledger['ldr_commission'], 2).((float)$ledger['agent_commission'] > 0 ? ' • Agent ₹'.number_format((float)$ledger['agent_commission'], 2) : '').((float)($ledger['platform_commission'] ?? 0) > 0 ? ' • Platform ₹'.number_format((float)$ledger['platform_commission'], 2) : '')" tone="blue" icon-name="account_balance_wallet" />
            <x-admin.stat-card label="Actual Supplies Deducted" :value="'₹'.number_format((float)$ledger['actual_supplies_deductions'], 2)"
                               :subtext="'Bedsheet ₹'.number_format((float)$ledger['bedsheet_deductions'], 2).' • Water ₹'.number_format((float)$ledger['water_bottle_deductions'], 2)" tone="rose" icon-name="inventory_2" />
            <x-admin.stat-card label="Remaining Owner Payable" :value="'₹'.number_format((float)$ledger['remaining_payable'], 2)"
                               :subtext="'Direct Receipts ₹'.number_format((float)$ledger['direct_owner_receipts'], 2).' • Paid ₹'.number_format((float)$ledger['earlier_owner_payments'], 2)" tone="emerald" icon-name="payments" />
            <x-admin.stat-card label="Prior Unpaid Finalized Vouchers" :value="'₹'.number_format((float)$ledger['prior_unpaid_voucher_balance'], 2)"
                               :subtext="'Agency Comm. Receivable: ₹'.number_format((float)$ledger['agency_commission_receivable'], 2)" tone="amber" icon-name="receipt_long" />
        </div>

        <!-- Bus-wise Breakdown -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-ldr-navy">Bus-Wise Ledger Breakdown</h2>
            </div>
            @if(count($busBreakdown) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Bus Number</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Gross Fare</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Net Owner</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Supplies</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Direct Receipts</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Paid</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($busBreakdown as $item)
                                @php $b = $item['bus']; $s = $item['summary']; @endphp
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">
                                        <a href="{{ route('admin.owner-ledgers.show', ['busOwner' => $owner, 'bus_id' => $b->id]) }}" class="text-sky-700 hover:underline">{{ $b->bus_number }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-right">₹{{ number_format((float)$s['gross_fare'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">₹{{ number_format((float)$s['net_owner_payable'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-rose-700">₹{{ number_format((float)$s['actual_supplies_deductions'], 2) }}</td>
                                    <td class="px-4 py-3 text-right">₹{{ number_format((float)$s['direct_owner_receipts'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700">₹{{ number_format((float)$s['earlier_owner_payments'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold text-ldr-navy">₹{{ number_format((float)$s['remaining_payable'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No buses assigned to this owner" description="Assign buses from Bus Master to track bus-wise ledgers." />
            @endif
        </div>

        <!-- Owner Payment History -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-ldr-navy">Recent Owner Payments</h2>
                <a href="{{ route('admin.owner-payments.index', ['owner_id' => $owner->id]) }}" class="text-xs font-semibold text-sky-600">+ Record Payout</a>
            </div>
            @if($ownerPayments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Bus</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Collected By</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Voucher</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Mode</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($ownerPayments as $p)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-ldr-navy">{{ $p->payment_reference }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $p->payment_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $p->bus_number_snapshot }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $p->collected_by_name ?: '—' }}</td>
                                    <td class="px-4 py-3 text-slate-600">
                                        @if($p->ownerVoucher)
                                            <a href="{{ route('admin.owner-vouchers.show', $p->ownerVoucher) }}" class="text-sky-700 hover:underline">{{ $p->ownerVoucher->voucher_number }}</a>
                                        @else
                                            <span class="text-slate-400">Unlinked / Advance</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $p->payment_mode->label() }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-700">₹{{ number_format((float)$p->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No owner payments recorded" description="Pre-voucher advances or voucher settlements will list here." />
            @endif
        </div>
    </div>
@endsection
