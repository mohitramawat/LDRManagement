@extends('layouts.admin')

@section('title', 'Reports - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Reports</span>
@endsection

@section('content')
    <div x-data="{ tab: @js($tab), ooPeriod: @js($ooPeriod), reportMonth: @js((int)$month), reportYear: @js((int)$year) }" class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-[#D4A574]/35 shadow-sm p-4 sm:p-5 space-y-4 print:shadow-none">
            <!-- Row 1: Title + Monthly PDF + Print -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-extrabold text-[#442E3A]">Reports</h1>
                    <p class="text-xs text-[#8B6F7E] mt-0.5">Income, collections, ledgers &amp; monthly PDF summary.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <form method="GET" action="{{ route('admin.reports.monthly-office.pdf') }}"
                          class="inline-flex items-center gap-1.5 bg-[#FDF6EE] border border-[#D4A574]/60 rounded-xl p-1">
                        <select name="month" x-model.number="reportMonth" aria-label="Report Month"
                                class="rounded-lg bg-white border border-[#D4A574]/50 px-2.5 py-1.5 text-xs font-semibold text-[#442E3A] focus:outline-none focus:border-[#442E3A]">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}">{{ date('M', mktime(0,0,0,$m,1)) }}</option>
                            @endfor
                        </select>
                        <input type="number" name="year" x-model.number="reportYear" min="2020" max="2100" aria-label="Report Year"
                               class="w-[4.5rem] rounded-lg bg-white border border-[#D4A574]/50 px-2 py-1.5 text-xs font-semibold text-[#442E3A] focus:outline-none focus:border-[#442E3A]">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-bold shadow-xs transition">
                            <span class="material-symbols-rounded text-[16px]" aria-hidden="true">picture_as_pdf</span>
                            <span>Monthly PDF</span>
                        </button>
                    </form>
                    <button type="button" onclick="window.print()" title="Print View"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#D4A574] hover:bg-[#FDF6EE] text-xs font-semibold text-[#442E3A] shadow-2xs transition">
                        <span class="material-symbols-rounded text-[16px]" aria-hidden="true">print</span>
                        <span>Print</span>
                    </button>
                </div>
            </div>

            <!-- Row 2: Full-Width Bordered Pill Tabs (No Awkward Wrapping) -->
            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100 print:hidden">
                @foreach([
                    'income' => 'Collections & Payments',
                    'bookings' => 'Booking Reports',
                    'owners' => 'Owner Settlements',
                    'others' => 'Other Office Settlements',
                    'supplies' => 'Daily Supplies',
                    'expenses' => 'Expenses & Net Income',
                ] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}'
                                ? 'bg-[#442E3A] text-white border-[#442E3A] shadow-sm'
                                : 'bg-white text-[#442E3A] border-slate-200 hover:border-[#D4A574] hover:bg-[#FDF6EE] hover:text-[#442E3A]'"
                            class="px-3.5 py-2 rounded-xl border text-xs font-semibold transition whitespace-nowrap">{{ $label }}</button>
                @endforeach
            </div>

            <!-- Row 3: Simple Date Range Filter -->
            <form method="GET" action="{{ route('admin.reports.index') }}"
                  class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 print:hidden">
                <input type="hidden" name="tab" :value="tab">
                <input type="hidden" name="month" :value="reportMonth">
                <input type="hidden" name="year" :value="reportYear">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#8B6F7E]">Date Range Filter</span>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="date" name="from_date" value="{{ $fromDate }}" aria-label="From Date"
                           class="rounded-xl border border-slate-200 bg-[#FBF8F5] px-3 py-1.5 text-xs font-medium text-[#442E3A] focus:bg-white focus:outline-none focus:border-[#D4A574]">
                    <span class="text-xs font-semibold text-[#8B6F7E]">to</span>
                    <input type="date" name="to_date" value="{{ $toDate }}" aria-label="To Date"
                           class="rounded-xl border border-slate-200 bg-[#FBF8F5] px-3 py-1.5 text-xs font-medium text-[#442E3A] focus:bg-white focus:outline-none focus:border-[#D4A574]">
                    <button type="submit"
                            class="px-4 py-1.5 rounded-xl bg-[#D4A574] hover:bg-[#442E3A] text-[#442E3A] hover:text-white border border-[#B6844E]/60 hover:border-[#442E3A] text-xs font-bold shadow-2xs transition">
                        Apply
                    </button>
                    @if($fromDate || $toDate)
                        <a href="{{ route('admin.reports.index', ['tab' => $tab]) }}"
                           class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:border-rose-300 hover:bg-rose-50 text-xs font-semibold text-slate-600 hover:text-rose-700 transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- TAB 1: Collections, Payment Breakdown, Outstanding, Reversals & Credits -->
        <div x-show="tab === 'income'" x-cloak class="space-y-4">
            @php
                $colParts = [];
                if ((float)$summary['office_cash'] != 0.0) { $colParts[] = 'Cash ₹'.number_format((float)$summary['office_cash'], 0); }
                if ((float)$summary['office_upi'] != 0.0) { $colParts[] = 'UPI ₹'.number_format((float)$summary['office_upi'], 0); }
                if ((float)$summary['office_bank_collection'] != 0.0) { $colParts[] = 'Bank ₹'.number_format((float)$summary['office_bank_collection'], 0); }
                $nonBankOther = (float)$summary['office_other_modes'] - (float)$summary['office_bank_collection'];
                if (abs($nonBankOther) >= 0.01) { $colParts[] = 'Other ₹'.number_format($nonBankOther, 0); }
                $colSubtext = $colParts ? implode(' • ', $colParts) : 'No office receipts yet';
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-admin.stat-card label="Gross Ticket Sales" :value="'₹'.number_format((float)$summary['gross_ticket_sales'], 2)" :subtext="$summary['total_bookings'].' bookings • '.$summary['total_seats_sold'].' total seats'" tone="blue" icon-name="confirmation_number" />
                <x-admin.stat-card label="SLDR Commission Income" :value="'₹'.number_format((float)$summary['ldr_commission_income'], 2)" :subtext="'Offline ₹'.number_format((float)$summary['offline_ldr_commission'], 0).' • Online ₹'.number_format((float)$summary['online_ldr_commission'], 0)" tone="emerald" icon-name="trending_up" />
                <x-admin.stat-card label="Office Collection" :value="'₹'.number_format((float)$summary['office_collection'], 2)" :subtext="$colSubtext" tone="indigo" icon-name="account_balance" />
                <x-admin.stat-card label="Net Office Income" :value="'₹'.number_format((float)$summary['net_office_income'], 2)" :subtext="'SLDR ₹'.number_format((float)$summary['ldr_commission_income'], 0).' − Exp ₹'.number_format((float)$summary['office_expenses'], 0)" tone="amber" icon-name="currency_rupee" />
            </div>

            <!-- Offline vs Online Side-by-Side Comparison -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/95 border border-[#D4A574]/35 shadow-sm p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-[#442E3A]">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#442E3A]"></span>
                            Offline Summary ({{ $offlineVsOnline['offline']['count'] }} Bookings)
                        </span>
                        <a href="{{ route('admin.reports.index', array_merge(request()->except('page'), ['tab' => 'bookings', 'channel' => 'offline'])) }}" class="text-[11px] font-bold text-[#B6844E] hover:text-[#442E3A]">View List &rarr;</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs pt-1">
                        <div class="rounded-xl bg-[#FBF8F5] p-2"><div class="text-[10px] text-slate-500">Gross</div><div class="font-extrabold text-[#442E3A]">₹{{ number_format((float)$offlineVsOnline['offline']['gross_fare'], 2) }}</div></div>
                        <div class="rounded-xl bg-emerald-50/70 p-2"><div class="text-[10px] text-emerald-700">SLDR Comm.</div><div class="font-extrabold text-emerald-800">₹{{ number_format((float)$offlineVsOnline['offline']['ldr_commission'], 2) }}</div></div>
                        <div class="rounded-xl bg-blue-50/70 p-2"><div class="text-[10px] text-blue-700">Agent / Other</div><div class="font-extrabold text-blue-900">₹{{ number_format((float)$offlineVsOnline['offline']['agent_commission'] + (float)$offlineVsOnline['offline']['other_office_share'], 2) }}</div></div>
                        <div class="rounded-xl bg-[#FDF6EE] border border-[#D4A574]/40 p-2"><div class="text-[10px] text-[#8B6F7E]">Owner Payable</div><div class="font-extrabold text-[#442E3A]">₹{{ number_format((float)$offlineVsOnline['offline']['owner_payable'], 2) }}</div></div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white/95 border border-indigo-200/80 shadow-sm p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-indigo-800">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                            Online Platform Summary ({{ $offlineVsOnline['online']['count'] }} Bookings)
                        </span>
                        <a href="{{ route('admin.reports.index', array_merge(request()->except('page'), ['tab' => 'bookings', 'channel' => 'online'])) }}" class="text-[11px] font-bold text-indigo-700 hover:underline">View List &rarr;</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs pt-1">
                        <div class="rounded-xl bg-indigo-50/50 p-2"><div class="text-[10px] text-slate-500">Gross</div><div class="font-extrabold text-indigo-950">₹{{ number_format((float)$offlineVsOnline['online']['gross_fare'], 2) }}</div></div>
                        <div class="rounded-xl bg-emerald-50/70 p-2"><div class="text-[10px] text-emerald-700">SLDR Comm.</div><div class="font-extrabold text-emerald-800">₹{{ number_format((float)$offlineVsOnline['online']['ldr_commission'], 2) }}</div></div>
                        <div class="rounded-xl bg-purple-50/70 p-2"><div class="text-[10px] text-purple-700">Platform (15%)</div><div class="font-extrabold text-purple-900">₹{{ number_format((float)$offlineVsOnline['online']['platform_commission'], 2) }}</div></div>
                        <div class="rounded-xl bg-indigo-50 border border-indigo-200 p-2"><div class="text-[10px] text-indigo-700">Owner Payable</div><div class="font-extrabold text-indigo-950">₹{{ number_format((float)$offlineVsOnline['online']['owner_payable'], 2) }}</div></div>
                    </div>
                </div>
            </div>

            <!-- Useful Live Reports Grid (2x2) — Replaces 3 Empty Cards -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- 1. Channel-Wise Earnings Summary -->
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ldr-navy">Channel-Wise Earnings Summary</h2>
                        <span class="text-[11px] font-semibold text-teal-700">Offline &amp; Online Split</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Channel</th>
                                    <th class="px-3 py-2.5 text-center font-semibold">Seats</th>
                                    <th class="px-3 py-2.5 text-right font-semibold">Gross</th>
                                    <th class="px-3 py-2.5 text-right font-semibold">SLDR Comm.</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Owner / Cut</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($tab1Metrics['channels'] as $ch)
                                    <tr class="hover:bg-sky-50/40">
                                        <td class="px-4 py-2.5 font-bold text-ldr-navy">
                                            {{ $ch['label'] }}
                                            <span class="text-[10px] font-normal text-slate-400">({{ $ch['bookings'] }})</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-semibold">{{ $ch['seats'] }}</td>
                                        <td class="px-3 py-2.5 text-right">₹{{ number_format((float)$ch['gross_fare'], 2) }}</td>
                                        <td class="px-3 py-2.5 text-right font-bold text-emerald-700">₹{{ number_format((float)$ch['ldr_commission'], 2) }}</td>
                                        <td class="px-4 py-2.5 text-right text-slate-600">
                                            @if($ch['key'] === 'other_office')
                                                ₹{{ number_format((float)$ch['third_party_cut'], 2) }}
                                            @else
                                                ₹{{ number_format((float)$ch['owner_share'], 2) }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Payment Mode Collection Breakdown -->
                @php
                    $tab1OfficeCol = max(0.0, (float) $summary['office_collection']);
                    $barCls = ['bg-teal-600', 'bg-blue-600', 'bg-indigo-600', 'bg-amber-500', 'bg-slate-500'];
                @endphp
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-sm font-bold text-ldr-navy">Collection Mode Breakdown</h2>
                        <span class="text-xs font-extrabold text-teal-700">Office: ₹{{ number_format($tab1OfficeCol, 2) }}</span>
                    </div>
                    <div class="space-y-2.5">
                        @foreach($tab1Metrics['modes'] as $idx => $mode)
                            @php
                                $mVal = (float) $mode['amount'];
                                $mPct = $tab1OfficeCol > 0 ? min(100, max(0, round(($mVal / $tab1OfficeCol) * 100, 1))) : 0;
                            @endphp
                            @if($mVal > 0 || $idx < 3)
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="font-semibold text-slate-700">{{ $mode['label'] }}</span>
                                        <span class="font-bold text-ldr-navy">₹{{ number_format($mVal, 2) }} <span class="text-[10px] text-slate-400">({{ $mPct }}%)</span></span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $barCls[$idx] ?? 'bg-slate-500' }}" style="width: {{ $mPct }}%"></div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex justify-between text-xs">
                        <span class="text-slate-500">Direct Owner / Driver (Outside Office)</span>
                        <span class="font-bold text-slate-700">₹{{ number_format((float)$tab1Metrics['direct_owner_receipts'], 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- 3. Profit, Expense & Outflow Snapshot -->
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ldr-navy">Profit, Expense &amp; Outflow Snapshot</h2>
                        <span class="text-[11px] text-slate-500">{{ $fromDate || $toDate ? 'Filtered Range' : 'All-Time Live' }}</span>
                    </div>
                    <div class="text-xs space-y-2 pt-1">
                        <div class="flex justify-between"><span class="text-slate-600">Offline SLDR Commission</span><span class="font-bold text-ldr-navy">₹{{ number_format((float)$summary['offline_ldr_commission'], 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-600">Online Platform SLDR Commission</span><span class="font-bold text-indigo-700">₹{{ number_format((float)$summary['online_ldr_commission'], 2) }}</span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-1.5"><span class="font-semibold text-slate-700">Total SLDR Income</span><span class="font-extrabold text-emerald-700">₹{{ number_format((float)$summary['ldr_commission_income'], 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-600">Less: Office Expenses</span><span class="font-bold text-rose-700">−₹{{ number_format((float)$summary['office_expenses'], 2) }}</span></div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-sm"><span class="font-extrabold text-ldr-navy">Net Office Income</span><span class="font-extrabold {{ (float)$summary['net_office_income'] >= 0 ? 'text-teal-700' : 'text-rose-700' }}">₹{{ number_format((float)$summary['net_office_income'], 2) }}</span></div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-2">
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-2.5">
                            <div class="text-[10px] font-bold uppercase text-slate-500">Owner Payouts Paid</div>
                            <div class="text-xs font-extrabold text-ldr-navy mt-0.5">₹{{ number_format((float)$tab1Metrics['owner_paid_total'], 2) }}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-2.5">
                            <div class="text-[10px] font-bold uppercase text-slate-500">Daily Supplies Issued</div>
                            <div class="text-xs font-extrabold text-ldr-navy mt-0.5">₹{{ number_format((float)$tab1Metrics['supplies_total'], 2) }}</div>
                        </div>
                        <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-2.5">
                            <div class="text-[10px] font-bold uppercase text-amber-800">Pending Owner Payable</div>
                            <div class="text-xs font-extrabold text-amber-900 mt-0.5">₹{{ number_format((float)$summary['pending_owner_payable'], 2) }}</div>
                        </div>
                        <div class="rounded-xl bg-sky-50/70 border border-sky-200/80 p-2.5">
                            <div class="text-[10px] font-bold uppercase text-sky-800">Pending Other Office</div>
                            <div class="text-xs font-extrabold text-ldr-navy mt-0.5">₹{{ number_format((float)$summary['pending_other_office_payable'], 2) }}</div>
                        </div>
                    </div>
                </div>

                <!-- 4. Recent Booking Payment History -->
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-ldr-navy">Recent Booking Payment History ({{ $paymentHistory->count() }})</h2>
                    </div>
                    @if($paymentHistory->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                        <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                        <th class="px-4 py-2.5 text-left font-semibold">Channel / Mode</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($paymentHistory as $pay)
                                        <tr>
                                            <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $pay->payment_reference }}</td>
                                            <td class="px-4 py-2.5 text-slate-600">{{ $pay->payment_date->format('d M Y') }}</td>
                                            <td class="px-4 py-2.5">{{ $pay->collection_channel->label() }} &bull; {{ $pay->payment_mode->label() }}</td>
                                            <td class="px-4 py-2.5 text-right font-bold {{ (float)$pay->amount < 0 ? 'text-rose-700' : 'text-emerald-700' }}">₹{{ number_format((float)$pay->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <x-admin.empty-state title="No booking payments recorded" description="Customer receipts will appear here." />
                    @endif
                </div>
            </div>

            <!-- Conditional Alert Reports (Hidden when zero so zero empty clutter!) -->
            @if(count($outstandingBookings) > 0 || $reversalHistory->isNotEmpty() || $customerCredits->isNotEmpty())
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @if(count($outstandingBookings) > 0)
                        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                                <h2 class="text-sm font-bold text-ldr-navy">Customer Outstanding Balances ({{ count($outstandingBookings) }})</h2>
                                <span class="text-[11px] text-slate-500">Direct Owner receipts reduce balance</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-semibold">Booking Ref</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Customer</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Total</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Paid</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Due</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($outstandingBookings as $ob)
                                            <tr>
                                                <td class="px-4 py-2.5 font-bold text-sky-700"><a href="{{ route('admin.bookings.show', $ob['booking']) }}" class="hover:underline">{{ $ob['booking']->booking_reference }}</a></td>
                                                <td class="px-4 py-2.5">{{ $ob['booking']->customer_name }} ({{ $ob['booking']->customer_mobile }})</td>
                                                <td class="px-4 py-2.5 text-right">₹{{ number_format((float)$ob['booking']->total_fare, 2) }}</td>
                                                <td class="px-4 py-2.5 text-right text-emerald-700">₹{{ number_format((float)$ob['paid'], 2) }}</td>
                                                <td class="px-4 py-2.5 text-right font-bold text-rose-700">₹{{ number_format((float)$ob['due'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($reversalHistory->isNotEmpty())
                        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                                <h2 class="text-sm font-bold text-ldr-navy">Payment Reversal &amp; Replacement Audit ({{ $reversalHistory->count() }})</h2>
                                <span class="text-[11px] text-slate-500">Superseded entries netted cleanly</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Type</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Orig Ref</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Reason</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($reversalHistory as $rev)
                                            <tr>
                                                <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $rev->payment_reference }}</td>
                                                <td class="px-4 py-2.5"><x-admin.status-badge :variant="$rev->entry_type->value">{{ ucfirst($rev->entry_type->value) }}</x-admin.status-badge></td>
                                                <td class="px-4 py-2.5 text-slate-600">{{ $rev->original_payment_reference_snapshot ?: '—' }}</td>
                                                <td class="px-4 py-2.5 text-slate-600">{{ $rev->correction_reason ?: '—' }}</td>
                                                <td class="px-4 py-2.5 text-right font-bold {{ (float)$rev->amount < 0 ? 'text-rose-700' : 'text-emerald-700' }}">₹{{ number_format((float)$rev->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($customerCredits->isNotEmpty())
                        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                                <h2 class="text-sm font-bold text-ldr-navy">Customer Credits Report ({{ $customerCredits->count() }})</h2>
                                <span class="text-xs font-bold text-sky-700">Unallocated: ₹{{ number_format((float)$summary['unallocated_customer_credits'], 2) }}</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-semibold">Credit Ref</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Customer</th>
                                            <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                                            <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($customerCredits as $cc)
                                            <tr>
                                                <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $cc->credit_reference }}</td>
                                                <td class="px-4 py-2.5">{{ $cc->customer_name }} ({{ $cc->customer_mobile }})</td>
                                                <td class="px-4 py-2.5"><x-admin.status-badge :variant="$cc->status->value">{{ ucfirst($cc->status->value) }}</x-admin.status-badge></td>
                                                <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format((float)$cc->credit_amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- TAB 2: Booking Reports (Date/Bus/Route/Type/Passenger & Seats) -->
        <div x-show="tab === 'bookings'" x-cloak class="space-y-4">
            <!-- Offline / Online Quick Filter Pills (Scoped strictly to Booking Reports) -->
            <div class="rounded-2xl bg-white/95 border border-[#D4A574]/35 shadow-sm p-3.5 flex flex-wrap items-center justify-between gap-2 print:hidden">
                <div class="inline-flex rounded-xl bg-[#F5F0EB] p-1 border border-[#D4A574]/35 text-xs font-bold">
                    <a href="{{ route('admin.reports.index', array_filter(array_merge(request()->except(['channel', 'booking_type', 'page']), ['tab' => 'bookings']))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === '' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        All ({{ ($offlineVsOnline['offline']['count'] ?? 0) + ($offlineVsOnline['online']['count'] ?? 0) }})
                    </a>
                    <a href="{{ route('admin.reports.index', array_filter(array_merge(request()->except(['booking_type', 'page']), ['tab' => 'bookings', 'channel' => 'offline']))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === 'offline' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        Offline ({{ $offlineVsOnline['offline']['count'] ?? 0 }})
                    </a>
                    <a href="{{ route('admin.reports.index', array_filter(array_merge(request()->except(['booking_type', 'page']), ['tab' => 'bookings', 'channel' => 'online']))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === 'online' ? 'bg-indigo-700 text-white shadow-2xs' : 'text-indigo-800 hover:bg-white' }}">
                        Online ({{ $offlineVsOnline['online']['count'] ?? 0 }})
                    </a>
                </div>
                @if(($channel ?? '') !== '' || $bookingType || $busId || $search)
                    <a href="{{ route('admin.reports.index', array_filter(['tab' => 'bookings', 'from_date' => $fromDate, 'to_date' => $toDate])) }}"
                       class="text-xs font-semibold text-[#8B6F7E] hover:text-[#442E3A]">Clear Booking Filters</a>
                @endif
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-2xl bg-white/95 border border-slate-200 shadow-xs p-3.5">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Filtered Gross ({{ ($channel ?? '') !== '' ? ucfirst($channel) : 'All' }})</div>
                    <div class="text-lg font-extrabold text-[#442E3A] mt-0.5">₹{{ number_format((float)$filteredReportSummary['gross_fare'], 2) }}</div>
                    <div class="text-[11px] text-slate-500">{{ $filteredReportSummary['count'] }} bookings &bull; {{ $filteredReportSummary['seats'] }} seats</div>
                </div>
                <div class="rounded-2xl bg-white/95 border border-emerald-200 shadow-xs p-3.5">
                    <div class="text-[10px] font-bold uppercase text-emerald-700">SLDR Commission</div>
                    <div class="text-lg font-extrabold text-emerald-800 mt-0.5">₹{{ number_format((float)$filteredReportSummary['ldr_commission'], 2) }}</div>
                    <div class="text-[11px] text-slate-500">Office income earned</div>
                </div>
                <div class="rounded-2xl bg-white/95 border border-indigo-200 shadow-xs p-3.5">
                    <div class="text-[10px] font-bold uppercase text-indigo-700">Agent / Platform / Other</div>
                    <div class="text-lg font-extrabold text-indigo-900 mt-0.5">₹{{ number_format((float)$filteredReportSummary['agent_commission'] + (float)$filteredReportSummary['platform_commission'] + (float)$filteredReportSummary['other_office_share'], 2) }}</div>
                    <div class="text-[11px] text-slate-500">
                        Plat ₹{{ number_format((float)$filteredReportSummary['platform_commission'], 0) }} &bull; Agt ₹{{ number_format((float)$filteredReportSummary['agent_commission'], 0) }} &bull; Oth ₹{{ number_format((float)$filteredReportSummary['other_office_share'], 0) }}
                    </div>
                </div>
                <div class="rounded-2xl bg-white/95 border border-[#D4A574]/60 shadow-xs p-3.5">
                    <div class="text-[10px] font-bold uppercase text-[#8B6F7E]">Net Owner Payable</div>
                    <div class="text-lg font-extrabold text-[#442E3A] mt-0.5">₹{{ number_format((float)$filteredReportSummary['owner_payable'], 2) }}</div>
                    <div class="text-[11px] text-slate-500">Before daily bus supplies</div>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-4 print:hidden">
                <form method="GET" action="{{ route('admin.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
                    <input type="hidden" name="tab" value="bookings">
                    <select name="channel" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                        <option value="">All Channels</option>
                        <option value="offline" @selected(($channel ?? '') === 'offline')>Offline Only</option>
                        <option value="online" @selected(($channel ?? '') === 'online')>Online Only</option>
                    </select>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                    <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                    <select name="booking_type" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        <option value="">All Booking Types</option>
                        @foreach($bookingTypes as $bt)
                            <option value="{{ $bt->value }}" @selected($bookingType === $bt->value)>{{ $bt->label() }}</option>
                        @endforeach
                    </select>
                    <select name="bus_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        <option value="">All Buses</option>
                        @foreach($buses as $b)
                            <option value="{{ $b->id }}" @selected((string)$busId === (string)$b->id)>{{ $b->bus_number }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Booking ref, passenger, mobile..." class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Filter Bookings</button>
                </form>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">By Booking Type</h3>
                    @forelse($bookingTypeBreakdown as $row)
                        <div class="flex justify-between py-1.5 border-b border-slate-100 last:border-0 text-xs">
                            <span class="font-semibold text-ldr-navy">{{ $row['label'] }} ({{ $row['count'] }} &bull; {{ $row['seat_label'] ?? $row['seats'].' seats' }})</span>
                            <span class="font-bold">₹{{ number_format((float)$row['gross_fare'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No bookings matched.</p>
                    @endforelse
                </div>

                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">By Bus</h3>
                    @forelse($busBookingBreakdown as $row)
                        <div class="flex justify-between py-1.5 border-b border-slate-100 last:border-0 text-xs">
                            <span class="font-semibold text-ldr-navy">{{ $row['label'] }} ({{ $row['count'] }})</span>
                            <span class="font-bold">₹{{ number_format((float)$row['gross_fare'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No bookings matched.</p>
                    @endforelse
                </div>

                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">By Route</h3>
                    @forelse($routeBookingBreakdown as $row)
                        <div class="flex justify-between py-1.5 border-b border-slate-100 last:border-0 text-xs">
                            <span class="font-semibold text-ldr-navy">{{ $row['label'] }} ({{ $row['count'] }})</span>
                            <span class="font-bold">₹{{ number_format((float)$row['gross_fare'], 2) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No bookings matched.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ldr-navy">Passenger &amp; Seat Details Report ({{ $bookingsReport->total() }})</h2>
                </div>
                @if($bookingsReport->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Ref / Date</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Type</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Bus / Route</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Passenger &amp; Seats</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Fare</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">SLDR Comm.</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Agent / Plat. / Cut</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Net Payable</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($bookingsReport as $bk)
                                    @php
                                        $extraCuts = [];
                                        if ((float)$bk->agent_commission_amount > 0) $extraCuts[] = 'Agt ₹'.number_format((float)$bk->agent_commission_amount, 2);
                                        if ((float)$bk->platform_commission_amount > 0) $extraCuts[] = 'Plat ₹'.number_format((float)$bk->platform_commission_amount, 2);
                                        if ((float)$bk->other_office_share_amount > 0) $extraCuts[] = 'Oth ₹'.number_format((float)$bk->other_office_share_amount, 2);
                                    @endphp
                                    <tr class="hover:bg-sky-50/40">
                                        <td class="px-4 py-2.5">
                                            <a href="{{ route('admin.bookings.show', $bk) }}" class="font-bold text-sky-700 hover:underline">{{ $bk->booking_reference }}</a>
                                            <div class="text-[11px] text-slate-500">{{ $bk->travel_date->format('d M Y') }}</div>
                                        </td>
                                        <td class="px-4 py-2.5"><x-admin.status-badge :variant="$bk->booking_type->value">{{ $bk->booking_type->label() }}</x-admin.status-badge></td>
                                        <td class="px-4 py-2.5">
                                            <div class="font-semibold text-ldr-navy">{{ $bk->bus_number_snapshot ?: 'External / No Bus' }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $bk->route_name_snapshot }}</div>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            @php
                                                $repSeatDisp = \App\DTOs\OwnerVoucherPdfDto::formatBookingSeatDisplay(
                                                    (int) $bk->number_of_seats,
                                                    (string) $bk->seat_numbers_summary
                                                );
                                            @endphp
                                            <div class="font-semibold text-slate-800">{{ $bk->customer_name }} ({{ $bk->customer_mobile }})</div>
                                            <div class="text-[11px] {{ $repSeatDisp['is_shared_sitting'] ? 'text-[#0F766E] font-semibold' : 'text-slate-500' }}">
                                                {{ $repSeatDisp['headline'] }}@if($repSeatDisp['subtext']) &bull; {{ $repSeatDisp['subtext'] }}@endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format((float)$bk->total_fare, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-bold text-emerald-700">₹{{ number_format((float)$bk->ldr_commission_amount, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right text-[11px] font-semibold text-indigo-700 whitespace-nowrap">{{ $extraCuts ? implode(' • ', $extraCuts) : '—' }}</td>
                                        <td class="px-4 py-2.5 text-right font-extrabold text-ldr-navy whitespace-nowrap">
                                            @if($bk->booking_type === \App\Enums\BookingType::OtherOffice)
                                                ₹{{ number_format((float)$bk->other_office_share_amount, 2) }}
                                            @else
                                                ₹{{ number_format((float)$bk->owner_payable_before_supplies, 2) }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($bookingsReport->hasPages())
                        <div class="px-5 py-3 border-t border-slate-100">{{ $bookingsReport->links() }}</div>
                    @endif
                @else
                    <x-admin.empty-state title="No bookings found" description="Adjust filters to view booking records." />
                @endif
            </div>
        </div>

        <!-- TAB 3: Owner Financial Reports -->
        <div x-show="tab === 'owners'" x-cloak class="space-y-4">
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ldr-navy">Owner-Wise Ledger &amp; Agency Commission Receivable</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Owner</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Gross</th>
                                <th class="px-4 py-2.5 text-right font-semibold">SLDR / Agent</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Owner Share</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Supplies</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Paid + Direct</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Agency Receivable</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ownerSettlements as $os)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $os['owner_name'] }}</td>
                                    <td class="px-4 py-2.5 text-right">₹{{ number_format((float)$os['gross_fare'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right text-slate-600">₹{{ number_format((float)$os['ldr_commission'], 2) }} / ₹{{ number_format((float)$os['agent_commission'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold">₹{{ number_format((float)$os['net_owner_payable'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right text-rose-700">₹{{ number_format((float)$os['actual_supplies_deductions'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right text-emerald-700">₹{{ number_format((float)$os['earlier_owner_payments'] + (float)$os['direct_owner_receipts'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold text-ldr-navy">₹{{ number_format((float)$os['remaining_payable'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold text-blue-700">₹{{ number_format((float)$os['agency_commission_receivable'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="p-6 text-center text-slate-400">No Bus Owners registered.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100"><h2 class="text-sm font-bold text-ldr-navy">Bus-Wise Owner Ledger</h2></div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Bus / Owner</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Final Payable</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($busOwnerLedgers as $bl)
                                    <tr>
                                        <td class="px-4 py-2.5"><strong>{{ $bl['bus_number'] }}</strong> <span class="text-slate-500">&bull; {{ $bl['owner_name'] }}</span></td>
                                        <td class="px-4 py-2.5 text-right">₹{{ number_format((float)$bl['summary']['final_owner_payable'], 2) }}</td>
                                        <td class="px-4 py-2.5 text-right font-bold text-ldr-navy">₹{{ number_format((float)$bl['summary']['remaining_payable'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="p-6 text-center text-slate-400">No buses registered.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100"><h2 class="text-sm font-bold text-ldr-navy">Recent Owner Vouchers &amp; Payouts</h2></div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Voucher</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Bus</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Export</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($ownerVoucherHistory as $ov)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-sky-700"><a href="{{ route('admin.owner-vouchers.show', $ov) }}" class="hover:underline">{{ $ov->voucher_number }}</a></td>
                                        <td class="px-4 py-2.5">{{ $ov->bus_number_snapshot }} ({{ ucfirst($ov->workflow_status->value) }})</td>
                                        <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format((float)$ov->remaining_payable, 2) }}</td>
                                        <td class="px-4 py-2.5 text-right"><a href="{{ route('admin.owner-vouchers.pdf', $ov) }}" class="font-semibold text-emerald-700 hover:underline">Owner PDF</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="p-6 text-center text-slate-400">No owner vouchers generated yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: Other Office Reports (Combined + Mandatory Individual Commission & PDF) -->
        <div x-show="tab === 'others'" x-cloak class="space-y-4">
            <!-- Combined Summary -->
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-ldr-navy">Combined Other Office Ledger Summary</h2>
                    <span class="text-[11px] text-slate-500">Isolated from Owner Ledger; manual settled toggle never alters math</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Office</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Payable (90%)</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Paid</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Excess Credit</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Manual Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($otherOfficeSettlements as $oo)
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-ldr-navy">{{ $oo['office_name'] }}</td>
                                    <td class="px-4 py-2.5 text-right">₹{{ number_format((float)$oo['payable'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right text-emerald-700">₹{{ number_format((float)$oo['paid'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format((float)$oo['remaining'], 2) }}</td>
                                    <td class="px-4 py-2.5 text-right text-blue-700">₹{{ number_format((float)$oo['credit'], 2) }}</td>
                                    <td class="px-4 py-2.5"><x-admin.status-badge :variant="$oo['is_settled'] ? 'settled' : 'not_settled'">{{ $oo['is_settled'] ? 'Settled' : 'Open' }}</x-admin.status-badge></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-6 text-center text-slate-400">No Other Offices registered.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Individual Other Office Commission Report & PDF Export -->
            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-extrabold text-ldr-navy">Individual Other Office Commission &amp; PDF Report</h2>
                        <p class="text-xs text-slate-500">Select an Other Office and period (Daily / Weekly / Monthly / Custom) to inspect tickets, commission &amp; download A4 PDF.</p>
                    </div>
                    @if($selectedOtherOffice)
                        <a href="{{ route('admin.reports.other-office-individual.pdf', [
                            'other_office_id' => $selectedOtherOffice->id,
                            'oo_period' => $ooPeriod,
                            'oo_from_date' => $ooFromDate,
                            'oo_to_date' => $ooToDate,
                        ]) }}"
                           class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0">
                            Download PDF ({{ $selectedOtherOffice->office_name }})
                        </a>
                    @endif
                </div>

                <form method="GET" action="{{ route('admin.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 print:hidden">
                    <input type="hidden" name="tab" value="others">
                    <select name="other_office_id" required class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                        <option value="">Select Other Office</option>
                        @foreach($otherOffices as $oo)
                            <option value="{{ $oo->id }}" @selected($selectedOtherOffice?->id === $oo->id)>{{ $oo->office_name }}</option>
                        @endforeach
                    </select>
                    <select name="oo_period" x-model="ooPeriod" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold">
                        <option value="daily">Daily (Today)</option>
                        <option value="weekly">Weekly (Last 7 Days)</option>
                        <option value="monthly">Monthly (This Month)</option>
                        <option value="custom">Custom Date Range</option>
                    </select>
                    <input type="date" name="oo_from_date" value="{{ $ooFromDate }}" :disabled="ooPeriod !== 'custom'" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs disabled:opacity-50">
                    <input type="date" name="oo_to_date" value="{{ $ooToDate }}" :disabled="ooPeriod !== 'custom'" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs disabled:opacity-50">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Load Individual Report</button>
                </form>

                @if($individualOfficeReport)
                    <div class="rounded-xl bg-sky-50/70 border border-sky-200 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="text-slate-500">Office:</span> <strong class="text-ldr-navy text-sm">{{ $selectedOtherOffice->office_name }}</strong>
                                &bull; <span class="text-slate-500">Period:</span> <strong>{{ $ooPeriodLabel }}</strong>
                            </div>
                            <x-admin.status-badge :variant="$individualOfficeReport['ledger']['is_settled'] ? 'settled' : 'not_settled'">
                                {{ $individualOfficeReport['ledger']['is_settled'] ? 'Manually Settled' : 'Manual Status: Open' }}
                            </x-admin.status-badge>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Total Tickets</div><div class="text-base font-extrabold text-ldr-navy">{{ $individualOfficeReport['total_tickets'] }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Total Ticket Fare</div><div class="text-base font-extrabold text-ldr-navy">₹{{ number_format((float)$individualOfficeReport['total_fare'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Other Office Share (90%)</div><div class="text-base font-extrabold text-indigo-700">₹{{ number_format((float)$individualOfficeReport['ledger']['payable'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">SLDR Commission (10%)</div><div class="text-base font-extrabold text-emerald-700">₹{{ number_format((float)$individualOfficeReport['ldr_commission_total'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Total Paid</div><div class="text-base font-extrabold text-emerald-700">₹{{ number_format((float)$individualOfficeReport['ledger']['paid'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Remaining Payable</div><div class="text-base font-extrabold text-rose-700">₹{{ number_format((float)$individualOfficeReport['ledger']['remaining'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Excess Credit</div><div class="text-base font-extrabold text-blue-700">₹{{ number_format((float)$individualOfficeReport['ledger']['credit'], 2) }}</div></div>
                            <div class="bg-white rounded-xl p-3 border border-sky-100"><div class="text-slate-500">Manual Settlement</div><div class="text-sm font-bold text-ldr-navy">{{ $individualOfficeReport['ledger']['is_settled'] ? 'Settled' : 'Not Settled' }}</div></div>
                        </div>
                    </div>

                    <!-- Booking Details Table -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Other Office Booking Details ({{ $individualOfficeReport['bookings']->count() }})</h3>
                        @if($individualOfficeReport['bookings']->isNotEmpty())
                            <div class="overflow-x-auto border border-slate-100 rounded-xl">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Booking Ref</th>
                                            <th class="px-3 py-2 text-left">Date</th>
                                            <th class="px-3 py-2 text-left">Passenger</th>
                                            <th class="px-3 py-2 text-left">From &rarr; To</th>
                                            <th class="px-3 py-2 text-right">Seats</th>
                                            <th class="px-3 py-2 text-right">Total Fare</th>
                                            <th class="px-3 py-2 text-right">Office Share (90%)</th>
                                            <th class="px-3 py-2 text-right">SLDR (10%)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($individualOfficeReport['bookings'] as $ob)
                                            @php
                                                $parts = explode(' - ', (string) $ob->route_name_snapshot, 2);
                                                $fromCity = $ob->route?->origin_city ?? ($parts[0] ?? '—');
                                                $toCity = $ob->route?->destination_city ?? ($parts[1] ?? '—');
                                            @endphp
                                            <tr>
                                                <td class="px-3 py-2 font-bold text-sky-700">{{ $ob->booking_reference }}</td>
                                                <td class="px-3 py-2">{{ $ob->travel_date->format('d M Y') }}</td>
                                                <td class="px-3 py-2">{{ $ob->customer_name }}</td>
                                                <td class="px-3 py-2 font-medium">{{ $fromCity }} &rarr; {{ $toCity }}</td>
                                                <td class="px-3 py-2 text-right">{{ $ob->number_of_seats }}</td>
                                                <td class="px-3 py-2 text-right font-semibold">₹{{ number_format((float)$ob->total_fare, 2) }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-indigo-700">₹{{ number_format((float)$ob->other_office_share_amount, 2) }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-emerald-700">₹{{ number_format((float)$ob->ldr_commission_amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <x-admin.empty-state title="No bookings for this office &amp; period" description="Change date range or select another Other Office." />
                        @endif
                    </div>

                    <!-- Payment History Table -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Other Office Payment History ({{ $individualOfficeReport['payments']->count() }})</h3>
                        @if($individualOfficeReport['payments']->isNotEmpty())
                            <div class="overflow-x-auto border border-slate-100 rounded-xl">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Payment Date</th>
                                            <th class="px-3 py-2 text-left">Mode</th>
                                            <th class="px-3 py-2 text-left">Reference</th>
                                            <th class="px-3 py-2 text-left">Notes</th>
                                            <th class="px-3 py-2 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($individualOfficeReport['payments'] as $op)
                                            <tr>
                                                <td class="px-3 py-2">{{ $op->payment_date->format('d M Y') }}</td>
                                                <td class="px-3 py-2 font-semibold">{{ $op->payment_mode->label() }}</td>
                                                <td class="px-3 py-2">{{ $op->transaction_reference ?: $op->payment_reference }}</td>
                                                <td class="px-3 py-2 text-slate-500">{{ $op->notes ?: '—' }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-emerald-700">₹{{ number_format((float)$op->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <x-admin.empty-state title="No settlement payments in this period" description="Payments recorded at office level survive booking deletion." />
                        @endif
                    </div>
                @else
                    <x-admin.empty-state title="No Other Offices registered" description="Add an Other Office in Master Management to run individual commission reports." />
                @endif
            </div>
        </div>

        <!-- TAB 5: Daily Supplies -->
        <div x-show="tab === 'supplies'" x-cloak class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex justify-between text-xs font-bold text-ldr-navy">
                <span>Daily Bus Supplies Report ({{ $supplies->count() }})</span>
                <span>Total Deductions: ₹{{ number_format((float)$suppliesTotal, 2) }}</span>
            </div>
            @if($supplies->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Bus</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Item</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($supplies as $s)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $s->issue_date->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 font-semibold">{{ $s->bus_number_snapshot }}</td>
                                    <td class="px-4 py-2.5">{{ $s->supply_item_name_snapshot }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold">₹{{ number_format((float)$s->total_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No supplies in selected filter" description="Record daily bus supplies to include them here." />
            @endif
        </div>

        <!-- TAB 6: Monthly, Category-wise & Date-wise Expenses + Net Office Income -->
        <div x-show="tab === 'expenses'" x-cloak class="space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-3">
                    <div class="flex justify-between items-center border-b border-slate-100 pb-2.5">
                        <h2 class="text-sm font-bold text-ldr-navy">Category Breakdown ({{ date('F Y', mktime(0,0,0,$month,1,$year)) }})</h2>
                        <span class="text-base font-extrabold text-rose-700">₹{{ number_format((float)$expenseMonthly['total_expenses'], 2) }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse($expenseMonthly['by_category'] as $catName => $amount)
                            <div class="py-2 flex justify-between">
                                <span class="font-medium text-slate-700">{{ $catName }}</span>
                                <span class="font-bold text-ldr-navy">₹{{ number_format((float)$amount, 2) }}</span>
                            </div>
                        @empty
                            <div class="py-6 text-center text-slate-400">No office expenses logged for this month.</div>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-3">
                    <div class="flex justify-between items-center border-b border-slate-100 pb-2.5">
                        <h2 class="text-sm font-bold text-ldr-navy">Net Office Income Reconciliation</h2>
                        <span class="text-[11px] text-slate-500">{{ $expenseStart }} to {{ $expenseEnd }}</span>
                    </div>
                    <div class="text-xs space-y-2">
                        <div class="flex justify-between"><span class="text-slate-600">SLDR Commission Income (Excludes Agent 10% &amp; Other Office 90%)</span><span class="font-bold text-emerald-700">₹{{ number_format((float)$netIncomePeriod['ldr_commission_income'], 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-600">Less: Monthly / Period Office Expenses</span><span class="font-bold text-rose-700">−₹{{ number_format((float)$netIncomePeriod['office_expenses'], 2) }}</span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-sm"><span class="font-extrabold text-ldr-navy">Net Office Income</span><span class="font-extrabold text-ldr-navy">₹{{ number_format((float)$netIncomePeriod['net_office_income'], 2) }}</span></div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100"><h2 class="text-sm font-bold text-ldr-navy">Date-Wise Office Expenses ({{ $expenseRows->count() }})</h2></div>
                @if($expenseRows->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px]">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Expense Date</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Category</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Description</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Mode / Paid To</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($expenseRows as $exp)
                                    <tr>
                                        <td class="px-4 py-2.5">{{ $exp->expense_date->format('d M Y') }}</td>
                                        <td class="px-4 py-2.5 font-semibold">{{ $exp->category?->name ?? '—' }}</td>
                                        <td class="px-4 py-2.5">{{ $exp->description }}</td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $exp->payment_mode->label() }}{{ $exp->paid_to ? ' • '.$exp->paid_to : '' }}</td>
                                        <td class="px-4 py-2.5 text-right font-bold text-rose-700">₹{{ number_format((float)$exp->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-admin.empty-state title="No office expenses in this period" description="Expenses logged on Office Expenses screen appear here." />
                @endif
            </div>
        </div>
    </div>
@endsection
