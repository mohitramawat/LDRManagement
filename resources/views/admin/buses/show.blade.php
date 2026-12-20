@extends('layouts.admin')

@section('title', 'Bus Details - ' . $bus->bus_number)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.buses.index') }}" class="hover:text-ldr-navy">Buses</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $bus->bus_number }}</span>
@endsection

@section('content')
    <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-extrabold text-ldr-navy">{{ $bus->bus_number }}</h1>
                <x-admin.status-badge :variant="$bus->is_active ? 'active' : 'inactive'">{{ $bus->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Internal Stable ID #{{ $bus->id }} • Owner:
                <span class="font-semibold text-ldr-navy">{{ $bus->owner?->name ?? 'N/A' }}</span>
                • Assigned Route:
                <span class="font-semibold text-sky-700">{{ $bus->currentRoute?->route_name ?? 'Not assigned' }}</span>
                • Online Office %:
                <span class="font-bold text-indigo-700">{{ $bus->effectiveOnlineOfficeCommissionRate() }}%{{ $bus->online_office_commission_rate === null ? ' (Default)' : '' }}</span>
                (Total {{ number_format(15 + (float) $bus->effectiveOnlineOfficeCommissionRate(), 2) }}% w/ 15% Platform)
                @if($bus->notes)
                    • {{ $bus->notes }}
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($bus->owner)
                <a href="{{ route('admin.owner-ledgers.show', $bus->owner) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-ldr-navy hover:bg-slate-50">Owner Ledger</a>
            @endif
            <a href="{{ route('admin.bookings.create', ['bus_id' => $bus->id]) }}" class="px-3.5 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold hover:bg-ldr-navy-dark">+ New Booking</a>
        </div>
    </div>

    <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-ldr-navy">Recent Bookings for {{ $bus->bus_number }}</h2>
        </div>
        @if($bus->bookings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-2.5 text-left font-semibold">Ref</th>
                            <th class="px-5 py-2.5 text-left font-semibold">Travel Date</th>
                            <th class="px-5 py-2.5 text-left font-semibold">Route</th>
                            <th class="px-5 py-2.5 text-left font-semibold">Customer</th>
                            <th class="px-5 py-2.5 text-right font-semibold">Fare</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($bus->bookings as $b)
                            <tr class="hover:bg-sky-50/40">
                                <td class="px-5 py-3 font-semibold text-sky-700"><a href="{{ route('admin.bookings.show', $b) }}" class="hover:underline">{{ $b->booking_reference }}</a></td>
                                <td class="px-5 py-3 text-slate-600">{{ $b->travel_date->format('d M Y') }}</td>
                                <td class="px-5 py-3 font-medium text-ldr-navy">{{ $b->route_name_snapshot }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $b->customer_name }} ({{ $b->customer_mobile }})</td>
                                <td class="px-5 py-3 text-right font-bold text-ldr-navy">₹{{ number_format((float)$b->total_fare, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty-state title="No bookings yet for this bus" description="Bookings assigned to this bus will list here." />
        @endif
    </div>
@endsection
