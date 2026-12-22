@extends('layouts.admin')

@section('title', 'Bookings - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Bookings</span>
@endsection

@section('content')
    <div class="space-y-4">
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-extrabold text-ldr-navy">Bookings</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Bookings across Offline (Direct Office, Travel Agent, Other Office) &amp; Online Platform channels.</p>
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('admin.bookings.deletion-logs') }}"
                       class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Deletion Logs
                    </a>
                    <a href="{{ route('admin.bookings.create') }}"
                       class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                        + New Booking
                    </a>
                </div>
            </div>

            <!-- Quick Offline / Online Filter Pills -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                <div class="inline-flex rounded-xl bg-[#F5F0EB] p-1 border border-[#D4A574]/35 text-xs font-bold">
                    <a href="{{ route('admin.bookings.index', array_filter(array_merge(request()->except(['channel', 'booking_type', 'page'])))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === '' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        All ({{ $channelCounts['all'] ?? $bookings->total() }})
                    </a>
                    <a href="{{ route('admin.bookings.index', array_filter(array_merge(request()->except(['booking_type', 'page']), ['channel' => 'offline']))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === 'offline' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        Offline ({{ $channelCounts['offline'] ?? 0 }})
                    </a>
                    <a href="{{ route('admin.bookings.index', array_filter(array_merge(request()->except(['booking_type', 'page']), ['channel' => 'online']))) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ ($channel ?? '') === 'online' ? 'bg-indigo-700 text-white shadow-2xs' : 'text-indigo-800 hover:bg-white' }}">
                        Online ({{ $channelCounts['online'] ?? 0 }})
                    </a>
                </div>
                @if(($channel ?? '') !== '' || request()->filled('search') || request()->filled('booking_type') || request()->filled('bus_id') || request()->filled('from_date') || request()->filled('to_date'))
                    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-[#8B6F7E] hover:text-[#442E3A]">Clear Filters</a>
                @endif
            </div>

            <form method="GET" action="{{ route('admin.bookings.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                @if(($channel ?? '') !== '')
                    <input type="hidden" name="channel" value="{{ $channel }}">
                @endif
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Ref, customer, mobile..."
                       class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium lg:col-span-2">
                <select name="booking_type" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Types</option>
                    @foreach($bookingTypes as $type)
                        <option value="{{ $type->value }}" @selected(request('booking_type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <select name="bus_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <option value="">All Buses</option>
                    @foreach($buses as $bus)
                        <option value="{{ $bus->id }}" @selected((string)request('bus_id') === (string)$bus->id)>{{ $bus->bus_number }}</option>
                    @endforeach
                </select>
                <input type="date" name="from_date" value="{{ request('from_date') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                <div class="flex gap-2">
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium flex-1 min-w-0">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shrink-0">Go</button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($bookings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Reference</th>
                                <th class="px-4 py-3 text-left font-semibold">Travel Date</th>
                                <th class="px-4 py-3 text-left font-semibold">Customer</th>
                                <th class="px-4 py-3 text-left font-semibold">Bus &amp; Journey</th>
                                <th class="px-4 py-3 text-left font-semibold">Seats</th>
                                <th class="px-4 py-3 text-right font-semibold">Total Fare</th>
                                <th class="px-4 py-3 text-left font-semibold">Payment</th>
                                <th class="px-4 py-3 text-left font-semibold">Type</th>
                                <th class="px-4 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($bookings as $booking)
                                @php
                                    $netPaid = (float) $booking->payments->sum('amount');
                                    $fareTotal = (float) $booking->total_fare;
                                    $dueAmt = max(0, $fareTotal - $netPaid);
                                    $payStatus = $dueAmt <= 0.009 ? 'Paid' : ($netPaid > 0.009 ? 'Partial' : 'Due');
                                    $payVariant = $payStatus === 'Paid' ? 'emerald' : ($payStatus === 'Partial' ? 'amber' : 'rose');
                                @endphp
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 font-bold text-sky-700 whitespace-nowrap">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="hover:underline">{{ $booking->booking_reference }}</a>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $booking->travel_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-ldr-navy">{{ $booking->customer_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $booking->customer_mobile }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-700">{{ $booking->bus_number_snapshot ?? ($booking->other_office_name_snapshot ?: 'Other Office Bus') }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $booking->route_name_snapshot }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php
                                            $seatDisp = \App\DTOs\OwnerVoucherPdfDto::formatBookingSeatDisplay(
                                                (int) $booking->number_of_seats,
                                                (string) $booking->seat_numbers_summary
                                            );
                                        @endphp
                                        <span class="font-semibold {{ $seatDisp['is_shared_sitting'] ? 'text-[#442E3A]' : 'text-ldr-navy' }}">{{ $seatDisp['headline'] }}</span>
                                        <div class="text-[11px] {{ $seatDisp['is_shared_sitting'] ? 'text-[#0F766E] font-semibold' : 'text-slate-500' }}">{{ $seatDisp['subtext'] }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-ldr-navy whitespace-nowrap">
                                        ₹{{ number_format((float)$booking->total_fare, 2) }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-admin.status-badge :variant="$payVariant">{{ $payStatus }}</x-admin.status-badge>
                                        @if($dueAmt > 0.009)
                                            <div class="text-[11px] text-rose-600 font-semibold mt-0.5">Due ₹{{ number_format($dueAmt, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-admin.status-badge :variant="$booking->booking_type->value">{{ $booking->booking_type->label() }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2.5">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">View</a>
                                        <a href="{{ route('admin.bookings.edit', $booking) }}" class="text-xs font-semibold text-slate-600 hover:text-ldr-navy">Edit</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($bookings->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $bookings->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No matching bookings" description="Create a manual booking or adjust the search filters.">
                    <x-slot:action>
                        <a href="{{ route('admin.bookings.create') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">
                            + New Booking
                        </a>
                    </x-slot:action>
                </x-admin.empty-state>
            @endif
        </div>
    </div>
@endsection
