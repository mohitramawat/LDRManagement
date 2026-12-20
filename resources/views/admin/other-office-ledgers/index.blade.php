@extends('layouts.admin')

@section('title', 'Other Office Ledger - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Other Office Ledger</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Other Office Ledgers</h1>
                <p class="text-xs text-slate-500 mt-0.5">Monetary payable/paid/credit math strictly isolated from Owner Ledger; manual Settled toggle never alters amounts.</p>
            </div>
            <form method="GET" action="{{ route('admin.other-office-ledgers.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search office..."
                       class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <select name="is_settled" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Status</option>
                    <option value="0" @selected(request('is_settled') === '0')>Open</option>
                    <option value="1" @selected(request('is_settled') === '1')>Settled</option>
                </select>
                <input type="date" name="from_date" value="{{ $fromDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <input type="date" name="to_date" value="{{ $toDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Apply</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if(count($otherOfficeLedgers) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Partner Office</th>
                                <th class="px-4 py-3 text-right font-semibold">Payable (90%)</th>
                                <th class="px-4 py-3 text-right font-semibold">Paid</th>
                                <th class="px-4 py-3 text-right font-semibold">Remaining</th>
                                <th class="px-4 py-3 text-right font-semibold">Office Credit</th>
                                <th class="px-4 py-3 text-left font-semibold">Manual Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($otherOfficeLedgers as $row)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-ldr-navy">
                                        <a href="{{ route('admin.other-office-ledgers.show', $row['other_office_id']) }}" class="text-sky-700 hover:underline">{{ $row['office_name'] }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-right">₹{{ number_format((float)$row['payable'], 2) }}</td>
                                    <td class="px-4 py-3 text-right text-emerald-700">₹{{ number_format((float)$row['paid'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold text-ldr-navy">₹{{ number_format((float)$row['remaining'], 2) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-blue-700">₹{{ number_format((float)$row['credit'], 2) }}</td>
                                    <td class="px-4 py-3">
                                        <x-admin.status-badge :variant="$row['is_settled'] ? 'settled' : 'not_settled'">
                                            {{ $row['is_settled'] ? 'Settled' : 'Open' }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('admin.other-office-ledgers.show', $row['other_office_id']) }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Manage &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No Other Offices matched" description="Add Partner Offices or clear filters to view their isolated ledgers." />
            @endif
        </div>
    </div>
@endsection
