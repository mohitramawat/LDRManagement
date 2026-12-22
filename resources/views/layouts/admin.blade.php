<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel - Shri L.D. Ramawat Travels')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,500,0,0&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-gradient-to-br from-[#FBF7F2] via-[#F7F9FC] to-[#F3ECE6] text-slate-800 antialiased"
      x-data="{ mobileNavOpen: false, userMenuOpen: false }"
      @keydown.window.ctrl.k.prevent="$refs.globalSearch?.focus()">

    <div class="min-h-screen flex p-2 sm:p-4 lg:p-5 gap-4 lg:gap-5 max-w-[1600px] mx-auto">

        <!-- Mobile Drawer Backdrop -->
        <div x-show="mobileNavOpen" x-transition.opacity x-cloak @click="mobileNavOpen = false"
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-2 sm:top-4 left-2 sm:left-4 z-50 lg:z-auto w-72 lg:w-64 shrink-0 h-[calc(100vh-1rem)] sm:h-[calc(100vh-2rem)] lg:h-[calc(100vh-2.5rem)] rounded-3xl bg-white/95 backdrop-blur-md border border-sky-100 shadow-lg shadow-sky-900/5 flex flex-col justify-between transition-transform duration-200 overflow-hidden">

            <!-- Brand Header -->
            <div class="p-5 pb-3 border-b border-slate-100 flex items-center justify-between gap-2">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <img src="{{ asset('assets/images/sldr-logo-web.png') }}" alt="Shri L.D. Ramawat Travels"
                         class="w-11 h-11 rounded-full object-contain bg-white shadow-sm border border-sky-100 shrink-0">
                    <div class="min-w-0">
                        <div class="text-sm font-extrabold text-ldr-navy truncate tracking-tight">Shri L.D. Ramawat</div>
                        <div class="text-[11px] text-slate-500 font-medium truncate">Travel Safe • Travel Smart</div>
                    </div>
                </a>
                <button type="button" @click="mobileNavOpen = false" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700" aria-label="Close navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Groups -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 text-sm" aria-label="Admin Sidebar">
                @php
                    $navLink = function (string $pattern, string $href, string $label, string $iconPath) {
                        $active = request()->routeIs($pattern);
                        $cls = $active
                            ? 'bg-gradient-to-r from-[#442E3A] to-[#5E4050] text-white shadow-md shadow-[#442E3A]/20 ring-1 ring-[#D4A574]/50 font-semibold'
                            : 'text-slate-600 hover:bg-[#FDF6EE] hover:text-[#442E3A] hover:ring-1 hover:ring-[#D4A574]/40 font-medium';
                        return compact('active', 'cls', 'href', 'label', 'iconPath');
                    };

                    $groups = [
                        'Overview' => [
                            $navLink('admin.dashboard', route('admin.dashboard'), 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'),
                        ],
                        'Operations' => [
                            $navLink('admin.bookings.*', route('admin.bookings.index'), 'Bookings', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'),
                            $navLink('admin.daily-supplies.*', route('admin.daily-supplies.index'), 'Daily Bus Supplies', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'),
                        ],
                        'Master Management' => [
                            $navLink('admin.cities.*', route('admin.cities.index'), 'Cities', 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z'),
                            $navLink('admin.bus-owners.*', route('admin.bus-owners.index'), 'Bus Owners', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'),
                            $navLink('admin.buses.*', route('admin.buses.index'), 'Buses', 'M8 17a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4zM4 6h16a2 2 0 012 2v7a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2z'),
                            $navLink('admin.routes.*', route('admin.routes.index'), 'Routes', 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'),
                            $navLink('admin.travel-agents.*', route('admin.travel-agents.index'), 'Travel Agents', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'),
                            $navLink('admin.other-offices.*', route('admin.other-offices.index'), 'Other Offices', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'),
                        ],
                        'Finance' => [
                            $navLink('admin.booking-payments.*', route('admin.booking-payments.index'), 'Booking Payments', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'),
                            $navLink('admin.owner-ledgers.*', route('admin.owner-ledgers.index'), 'Owner Ledger', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'),
                            $navLink('admin.owner-vouchers.*', route('admin.owner-vouchers.index'), 'Owner Vouchers', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'),
                            $navLink('admin.owner-payments.*', route('admin.owner-payments.index'), 'Owner Payments', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'),
                            $navLink('admin.other-office-ledgers.*', route('admin.other-office-ledgers.index'), 'Other Office Ledger', 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'),
                            $navLink('admin.other-office-payments.*', route('admin.other-office-payments.index'), 'Other Office Payments', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'),
                            $navLink('admin.customer-credits.*', route('admin.customer-credits.index'), 'Customer Credits', 'M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7'),
                            $navLink('admin.office-expenses.*', route('admin.office-expenses.index'), 'Office Expenses', 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'),
                        ],
                        'Reports' => [
                            $navLink('admin.reports.*', route('admin.reports.index'), 'Reports', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'),
                        ],
                        'Public Website' => [
                            $navLink('admin.website-data.*', route('admin.website-data.index'), 'Website Data', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'),
                        ],
                    ];
                @endphp

                @foreach($groups as $groupLabel => $items)
                    <div>
                        <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            {{ $groupLabel }}
                        </div>
                        <div class="space-y-1">
                            @foreach($items as $item)
                                <a href="{{ $item['href'] }}"
                                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13px] transition-all {{ $item['cls'] }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="{{ $item['iconPath'] }}" />
                                    </svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <!-- Sidebar Logout -->
            <div class="p-3.5 border-t border-slate-100">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 min-w-0 flex flex-col gap-4">

            <!-- Topbar -->
            <header class="rounded-2xl bg-white/90 backdrop-blur border border-sky-100 shadow-xs px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <button type="button" @click="mobileNavOpen = true"
                            class="lg:hidden p-2 rounded-xl bg-sky-50 text-ldr-navy hover:bg-sky-100 transition"
                            aria-label="Open navigation">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <form method="GET" action="{{ route('admin.bookings.index') }}" class="flex-1 max-w-md hidden sm:block">
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input x-ref="globalSearch"
                                   type="search"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Search bookings, customers, mobile... (Ctrl + K)"
                                   class="w-full pl-10 pr-4 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-xs sm:text-sm text-slate-700 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-400 transition">
                        </div>
                    </form>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <a href="{{ route('admin.bookings.create') }}"
                       title="New Booking"
                       aria-label="New Booking"
                       class="p-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-[#D4A574] hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] shadow-xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 4v16m8-8H4" />
                        </svg>
                    </a>

                    <a href="{{ route('home') }}" target="_blank" rel="noopener"
                       class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#D4A574] hover:bg-[#FDF6EE] text-xs font-semibold text-[#442E3A] transition">
                        Public Site
                    </a>

                    <a href="{{ route('admin.customer-credits.index') }}"
                       title="Customer Credits"
                       class="p-2 rounded-xl border border-slate-200 bg-white hover:border-[#D4A574] hover:bg-[#FDF6EE] text-slate-600 hover:text-[#442E3A] transition relative">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </a>

                    <!-- User Pill -->
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button type="button" @click="userMenuOpen = !userMenuOpen"
                                class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl bg-[#FDF6EE] hover:bg-[#F5E8D8] border border-[#D4A574]/40 transition">
                            <div class="w-7 h-7 rounded-lg bg-[#442E3A] text-[#D4A574] text-xs font-bold flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                            </div>
                            <div class="hidden sm:block text-left leading-tight">
                                <div class="text-xs font-bold text-ldr-navy">{{ auth()->user()->name }}</div>
                                <div class="text-[10px] font-semibold text-slate-500">Admin</div>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="userMenuOpen" x-transition x-cloak
                             class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <div class="text-[11px] text-slate-400">Signed in as</div>
                                <div class="text-xs font-bold text-ldr-navy truncate">{{ auth()->user()->email }}</div>
                            </div>
                            <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Account Session Overview
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Breadcrumbs -->
            @hasSection('breadcrumbs')
                <nav class="flex items-center gap-2 text-xs text-slate-500 px-1" aria-label="Breadcrumb">
                    @yield('breadcrumbs')
                </nav>
            @endif

            <!-- Flash Status -->
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 font-medium">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">Dismiss</button>
                </div>
            @endif

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <div class="font-bold text-xs uppercase tracking-wider text-rose-700 mb-1">Please fix the following issue(s):</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Page Content -->
            <main class="flex-1 space-y-5">
                @yield('content')
            </main>

            <footer class="text-center text-[11px] text-slate-400 py-2">
                &copy; {{ date('Y') }} Shri L.D. Ramawat Travels Management System &bull; Admin Portal
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
