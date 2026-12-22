@extends('layouts.admin')

@section('title', 'Dashboard - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <span class="font-semibold text-ldr-navy">Overview</span>
    <span>/</span>
    <span>Dashboard</span>
@endsection

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <style>
        .hero-display-font {
            font-family: 'Playfair Display', Georgia, serif;
        }
        .dash-glass {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .hero-art-mask {
            mask-image: linear-gradient(to left, rgba(0, 0, 0, 1) 52%, rgba(0, 0, 0, 0.55) 75%, rgba(0, 0, 0, 0) 100%);
            -webkit-mask-image: linear-gradient(to left, rgba(0, 0, 0, 1) 52%, rgba(0, 0, 0, 0.55) 75%, rgba(0, 0, 0, 0) 100%);
        }
        @keyframes pulseRing {
            0% { transform: scale(0.95); opacity: 0.75; }
            70% { transform: scale(1.9); opacity: 0; }
            100% { transform: scale(1.9); opacity: 0; }
        }
        .live-dot-ring::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background: #10B981;
            animation: pulseRing 2s ease-out infinite;
        }
    </style>
@endpush

@section('content')
    @php
        $totalTypeCount = max(array_sum($typeCounts), 1);
        $hasBookingsInSystem = array_sum($typeCounts) > 0;
        $directPct = $hasBookingsInSystem ? round(($typeCounts['direct_office'] ?? 0) * 100 / $totalTypeCount) : 0;
        $agentPct = $hasBookingsInSystem ? round(($typeCounts['agent'] ?? 0) * 100 / $totalTypeCount) : 0;
        $onlinePct = $hasBookingsInSystem ? round(($typeCounts['online_platform'] ?? 0) * 100 / $totalTypeCount) : 0;
        $otherPct = $hasBookingsInSystem ? max(0, 100 - $directPct - $agentPct - $onlinePct) : 0;

        $maxTrend = max(collect($trendSeries)->max('count') ?? 0, 1);
        $pointCount = count($trendSeries);
        $svgW = 520;
        $svgH = 140;
        $padX = 24;
        $padY = 18;
        $usableW = $svgW - ($padX * 2);
        $usableH = $svgH - ($padY * 2);
        $coords = [];
        foreach ($trendSeries as $idx => $pt) {
            $x = $pointCount > 1 ? $padX + ($idx * $usableW / ($pointCount - 1)) : ($svgW / 2);
            $y = $padY + $usableH - (($pt['count'] / $maxTrend) * $usableH);
            $coords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'label' => $pt['label'], 'count' => $pt['count'], 'fare' => $pt['fare']];
        }
        $polyline = collect($coords)->map(fn ($c) => "{$c['x']},{$c['y']}")->implode(' ');
        $areaPath = count($coords)
            ? 'M '.$coords[0]['x'].','.($svgH - $padY).' L '.collect($coords)->map(fn ($c) => "{$c['x']},{$c['y']}")->implode(' L ').' L '.end($coords)['x'].','.($svgH - $padY).' Z'
            : '';
    @endphp

    <!-- Hero Banner with Custom Rajasthan Coach Artwork -->
    <section class="relative overflow-hidden rounded-[28px] bg-[#FBF7F2] border border-[#D4A574]/40 shadow-lg shadow-[#442E3A]/5 p-6 sm:p-8">
        @if(file_exists(public_path('assets/images/dashboard-hero-preview.png')))
            <img src="{{ asset('assets/images/dashboard-hero-preview.png') }}?v={{ filemtime(public_path('assets/images/dashboard-hero-preview.png')) }}"
                 alt=""
                 aria-hidden="true"
                 class="hidden md:block hero-art-mask absolute inset-y-0 right-0 h-full w-[72%] lg:w-[66%] object-cover object-right pointer-events-none select-none opacity-95">
        @endif

        <div class="pointer-events-none absolute -top-24 -left-16 w-72 h-72 rounded-full bg-[#D4A574]/15 blur-3xl"></div>

        <div class="relative z-10 space-y-3 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/90 border border-[#D4A574]/50 text-[11px] font-bold text-[#442E3A] shadow-2xs">
                    <span class="relative inline-flex w-2 h-2 rounded-full bg-emerald-500 live-dot-ring"></span>
                    <span>Shri L.D. Ramawat Travels • Live Operations</span>
                </span>
                <span id="sldrLiveClock" class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/80 border border-slate-200/80 text-[11px] font-semibold text-slate-600 tabular-nums"></span>
            </div>

            <h1 class="hero-display-font text-3xl sm:text-[2.15rem] font-extrabold tracking-tight text-[#442E3A] leading-tight">
                Welcome Back, {{ auth()->user()->name }}!
            </h1>

            <p class="text-xs sm:text-sm text-[#5E4050]/85 max-w-xl leading-relaxed">
                Real-time command view of bookings, collections, fleet earnings &amp; monthly profitability across offline and online channels.
            </p>

            <!-- Quick Action Command Strip -->
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <a href="{{ route('admin.bookings.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-bold shadow-sm transition-all duration-200 hover:-translate-y-0.5">
                    <span class="material-symbols-rounded text-[16px]" aria-hidden="true">add_circle</span>
                    <span>New Booking</span>
                </a>
                <a href="{{ route('admin.daily-supplies.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl dash-glass border border-[#D4A574]/50 hover:border-[#442E3A] hover:bg-white text-[#442E3A] text-xs font-semibold shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                    <span class="material-symbols-rounded text-[16px] text-[#B6844E]" aria-hidden="true">inventory_2</span>
                    <span>Daily Supplies</span>
                </a>
                <a href="{{ route('admin.owner-vouchers.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl dash-glass border border-[#D4A574]/50 hover:border-[#442E3A] hover:bg-white text-[#442E3A] text-xs font-semibold shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                    <span class="material-symbols-rounded text-[16px] text-[#B6844E]" aria-hidden="true">receipt_long</span>
                    <span>Vouchers</span>
                </a>
                <a href="{{ route('admin.reports.monthly-office.pdf', ['year' => now()->year, 'month' => now()->month]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl dash-glass border border-teal-200 hover:border-teal-600 hover:bg-teal-50 text-teal-800 text-xs font-semibold shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                    <span class="material-symbols-rounded text-[16px]" aria-hidden="true">picture_as_pdf</span>
                    <span>Monthly PDF</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 4 Top KPI Stat Cards -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-admin.stat-card label="Total Bookings"
                           :value="number_format($summary['total_bookings'])"
                           :subtext="$summary['total_seats_sold'] . ' seats sold • Gross ₹' . number_format((float)$summary['gross_ticket_sales'], 2)"
                           tone="blue"
                           icon-name="confirmation_number"
                           :href="route('admin.bookings.index')" />

        @php
            $dashColParts = [];
            if ((float)$summary['office_cash'] != 0.0) { $dashColParts[] = 'Cash ₹'.number_format((float)$summary['office_cash'], 0); }
            if ((float)$summary['office_upi'] != 0.0) { $dashColParts[] = 'UPI ₹'.number_format((float)$summary['office_upi'], 0); }
            if ((float)$summary['office_bank_collection'] != 0.0) { $dashColParts[] = 'Bank ₹'.number_format((float)$summary['office_bank_collection'], 0); }
            $dashColSub = $dashColParts ? implode(' • ', $dashColParts) : 'No receipts yet';
        @endphp
        <x-admin.stat-card label="Office Collection"
                           :value="'₹' . number_format((float)$summary['office_collection'], 2)"
                           :subtext="$dashColSub"
                           tone="indigo"
                           icon-name="account_balance_wallet"
                           :href="route('admin.booking-payments.index')" />

        <x-admin.stat-card label="Active Buses"
                           :value="$activeBusesCount . ' / ' . $totalBusesCount"
                           subtext="Registered fleet in Bus Master"
                           tone="emerald"
                           icon-name="directions_bus"
                           :href="route('admin.buses.index')" />

        <x-admin.stat-card label="Net Office Income"
                           :value="'₹' . number_format((float)$summary['net_office_income'], 2)"
                           :subtext="'SLDR Comm. ₹' . number_format((float)$summary['ldr_commission_income'], 2) . ' (Off ₹' . number_format((float)$summary['offline_ldr_commission'], 0) . ' + Onl ₹' . number_format((float)$summary['online_ldr_commission'], 0) . ') − Exp. ₹' . number_format((float)$summary['office_expenses'], 0)"
                           tone="amber"
                           icon-name="currency_rupee"
                           :href="route('admin.reports.index')" />
    </section>

    <!-- Middle Analytics Grid -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <!-- Booking Trend Chart -->
        <div class="lg:col-span-5 rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-ldr-navy">Booking Analytics</h2>
                    <p class="text-xs text-slate-500">Bookings by travel date ({{ $range === '30d' ? 'Last 30 Days' : 'Last 7 Days' }})</p>
                </div>
                <div class="inline-flex rounded-xl bg-[#F5F0EB] p-0.5 text-xs font-semibold border border-[#D4A574]/30">
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['range' => '7d'])) }}"
                       class="px-2.5 py-1 rounded-lg transition {{ $range === '7d' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">7D</a>
                    <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['range' => '30d'])) }}"
                       class="px-2.5 py-1 rounded-lg transition {{ $range === '30d' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">30D</a>
                </div>
            </div>

            @if(collect($trendSeries)->sum('count') > 0)
                <div class="w-full overflow-x-auto">
                    <svg viewBox="0 0 {{ $svgW }} {{ $svgH + 22 }}" class="w-full h-44" role="img" aria-label="Booking trend chart">
                        <defs>
                            <linearGradient id="ldrBookingArea" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.28"/>
                                <stop offset="100%" stop-color="#3B82F6" stop-opacity="0.02"/>
                            </linearGradient>
                        </defs>
                        <path d="{{ $areaPath }}" fill="url(#ldrBookingArea)" />
                        <polyline points="{{ $polyline }}" fill="none" stroke="#2563EB" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round" />
                        @foreach($coords as $idx => $c)
                            @if($range === '7d' || $idx % 5 === 0 || $idx === count($coords) - 1)
                                <text x="{{ $c['x'] }}" y="{{ $svgH + 14 }}" text-anchor="middle" class="fill-slate-400 text-[10px] font-medium">{{ $c['label'] }}</text>
                            @endif
                            <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4" class="fill-white stroke-blue-600" stroke-width="2.2">
                                <title>{{ $c['label'] }}: {{ $c['count'] }} bookings (₹{{ number_format((float)$c['fare'], 2) }})</title>
                            </circle>
                        @endforeach
                    </svg>
                </div>
            @else
                <x-admin.empty-state title="No bookings in this window"
                                     description="Bookings created for dates inside this period will automatically plot here." />
            @endif
        </div>

        <!-- Booking Mix Donut -->
        <div class="lg:col-span-3 rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-ldr-navy">Booking Channels</h2>
                <p class="text-xs text-slate-500">All-time mix across booking types</p>
            </div>

            @if($hasBookingsInSystem)
                @php
                    $circ = 2 * pi() * 40;
                    $dDash = ($directPct / 100) * $circ;
                    $aDash = ($agentPct / 100) * $circ;
                    $onDash = ($onlinePct / 100) * $circ;
                    $oDash = ($otherPct / 100) * $circ;
                @endphp
                <div class="flex items-center justify-center my-4">
                    <div class="relative w-32 h-32">
                        <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#E2E8F0" stroke-width="12" />
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#10B981" stroke-width="12"
                                    stroke-dasharray="{{ $dDash }} {{ $circ }}" stroke-dashoffset="0" />
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#3B82F6" stroke-width="12"
                                    stroke-dasharray="{{ $aDash }} {{ $circ }}" stroke-dashoffset="-{{ $dDash }}" />
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#6366F1" stroke-width="12"
                                    stroke-dasharray="{{ $onDash }} {{ $circ }}" stroke-dashoffset="-{{ $dDash + $aDash }}" />
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#F59E0B" stroke-width="12"
                                    stroke-dasharray="{{ $oDash }} {{ $circ }}" stroke-dashoffset="-{{ $dDash + $aDash + $onDash }}" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <div class="text-lg font-extrabold text-ldr-navy">{{ array_sum($typeCounts) }}</div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Bookings</div>
                        </div>
                    </div>
                </div>
            @else
                <x-admin.empty-state title="No bookings yet" description="Booking type breakdown appears once bookings exist." />
            @endif

            <div class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Direct Office</span>
                    <span class="font-bold text-ldr-navy">{{ $typeCounts['direct_office'] ?? 0 }} ({{ $directPct }}%)</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>Travel Agent</span>
                    <span class="font-bold text-ldr-navy">{{ $typeCounts['agent'] ?? 0 }} ({{ $agentPct }}%)</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>Online Platform</span>
                    <span class="font-bold text-ldr-navy">{{ $typeCounts['online_platform'] ?? 0 }} ({{ $onlinePct }}%)</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-2 text-slate-600"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Other Office</span>
                    <span class="font-bold text-ldr-navy">{{ $typeCounts['other_office'] ?? 0 }} ({{ $otherPct }}%)</span>
                </div>
            </div>
        </div>

        <!-- Outstanding & Financial Summary -->
        <div class="lg:col-span-4 rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-sm font-bold text-ldr-navy">Financial Position</h2>
                    <p class="text-xs text-slate-500">Separated Owner &amp; Partner ledgers</p>
                </div>
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">All Reports &rarr;</a>
            </div>

            <div class="space-y-2.5 text-xs sm:text-sm">
                <a href="{{ route('admin.owner-ledgers.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-sky-50/70 hover:bg-sky-100/70 border border-sky-100 transition">
                    <div>
                        <div class="font-semibold text-ldr-navy">Owner Outstanding</div>
                        <div class="text-[11px] text-slate-500">Remaining payable across Bus Owners</div>
                    </div>
                    <div class="font-bold text-ldr-navy">₹{{ number_format((float)$summary['pending_owner_payable'], 2) }}</div>
                </a>

                <a href="{{ route('admin.other-office-ledgers.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-amber-50/70 hover:bg-amber-100/70 border border-amber-100 transition">
                    <div>
                        <div class="font-semibold text-amber-900">Other Office Outstanding</div>
                        <div class="text-[11px] text-amber-700/80">Isolated 90% partner payables</div>
                    </div>
                    <div class="font-bold text-amber-900">₹{{ number_format((float)$summary['pending_other_office_payable'], 2) }}</div>
                </a>

                <a href="{{ route('admin.office-expenses.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-rose-50/60 hover:bg-rose-100/60 border border-rose-100 transition">
                    <div>
                        <div class="font-semibold text-rose-900">Office Expenses</div>
                        <div class="text-[11px] text-rose-700/80">Recorded office overhead</div>
                    </div>
                    <div class="font-bold text-rose-900">₹{{ number_format((float)$summary['office_expenses'], 2) }}</div>
                </a>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <div class="p-2.5 rounded-xl bg-indigo-50/60 border border-indigo-100">
                        <div class="text-[11px] text-indigo-700">Online Platform Comm.</div>
                        <div class="text-xs sm:text-sm font-bold text-indigo-900 mt-0.5">₹{{ number_format((float)$summary['online_platform_commission_total'], 2) }}</div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                        <div class="text-[11px] text-emerald-700">Bank Collection</div>
                        <div class="text-xs sm:text-sm font-bold text-emerald-900 mt-0.5">₹{{ number_format((float)$summary['office_bank_collection'], 2) }}</div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="text-[11px] text-slate-500">Direct Owner Receipts</div>
                        <div class="text-xs sm:text-sm font-bold text-ldr-navy mt-0.5">₹{{ number_format((float)$summary['direct_owner_receipts'], 2) }}</div>
                    </div>
                    <a href="{{ route('admin.customer-credits.index') }}" class="p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition">
                        <div class="text-[11px] text-slate-500">Unallocated Credits</div>
                        <div class="text-xs sm:text-sm font-bold text-ldr-navy mt-0.5">₹{{ number_format((float)$summary['unallocated_customer_credits'], 2) }}</div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Bottom Tables: Recent Bookings & Recent Financial Activity -->
    <section class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-7 rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-ldr-navy">Recent Bookings</h2>
                    <p class="text-xs text-slate-500">Latest passenger reservations across your buses</p>
                </div>
                <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">View All &rarr;</a>
            </div>

            @if($recentBookings->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-semibold">Ref</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Passenger</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Bus &amp; Route</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Fare</th>
                                <th class="px-4 py-2.5 text-left font-semibold">Type</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentBookings as $booking)
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="px-4 py-3 font-semibold text-sky-700 whitespace-nowrap">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="hover:underline">{{ $booking->booking_reference }}</a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-ldr-navy">{{ $booking->customer_name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $booking->customer_mobile }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-700">{{ $booking->bus_number_snapshot ?? ($booking->other_office_name_snapshot ?: 'Other Office Bus') }}</div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-[180px]">{{ $booking->route_name_snapshot }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $booking->travel_date->format('d M, Y') }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-ldr-navy whitespace-nowrap">₹{{ number_format((float)$booking->total_fare, 2) }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-admin.status-badge :variant="$booking->booking_type->value">
                                            {{ $booking->booking_type->label() }}
                                        </x-admin.status-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state title="No bookings recorded yet" description="Create your first manual booking to see activity here.">
                    <x-slot:action>
                        <a href="{{ route('admin.bookings.create') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold hover:bg-ldr-navy-dark transition">
                            + New Booking
                        </a>
                    </x-slot:action>
                </x-admin.empty-state>
            @endif
        </div>

        <div class="xl:col-span-5 rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-ldr-navy">Recent Financial Activity</h2>
                    <p class="text-xs text-slate-500">Latest installment receipts &amp; adjustments</p>
                </div>
                <a href="{{ route('admin.booking-payments.index') }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">View All &rarr;</a>
            </div>

            @if($recentPayments->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach($recentPayments as $payment)
                        <div class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-sky-50/30">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold text-ldr-navy truncate">{{ $payment->payment_reference }}</span>
                                    <x-admin.status-badge :variant="$payment->collection_channel->value">
                                        {{ $payment->collection_channel->label() }}
                                    </x-admin.status-badge>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                    {{ $payment->booking?->customer_name ?? 'Booking' }} • {{ $payment->payment_mode->label() }} • {{ $payment->payment_date->format('d M Y') }}
                                </div>
                            </div>
                            <div class="text-right shrink-0 font-bold text-sm {{ (float)$payment->amount < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ (float)$payment->amount < 0 ? '−₹'.number_format(abs((float)$payment->amount), 2) : '+₹'.number_format((float)$payment->amount, 2) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-admin.empty-state title="No payment activity yet" description="Booking payment installments and corrections will appear here." />
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const clockEl = document.getElementById('sldrLiveClock');
            const tickClock = () => {
                if (!clockEl) return;
                clockEl.textContent = new Date().toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            };
            tickClock();
            setInterval(tickClock, 1000);
        })();
    </script>
@endpush
