<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Management Portal - Shri L.D. Ramawat Travels')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ldr-surface text-slate-800 antialiased" x-data="{ userMenuOpen: false }">
    <div class="min-h-screen flex flex-col">
        <!-- Top Application Bar -->
        <header class="bg-ldr-navy text-white border-b-2 border-ldr-gold shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <img src="{{ asset('assets/images/sldr-logo-web.png') }}" alt="Shri L.D. Ramawat Travels"
                             class="w-10 h-10 rounded-full object-contain bg-white shadow">
                        <div>
                            <div class="text-sm sm:text-base font-bold tracking-tight text-white">Shri L.D. Ramawat Travels</div>
                            <div class="text-[11px] uppercase tracking-wider text-ldr-gold font-semibold">Management System</div>
                        </div>
                    </a>
                </div>

                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}"
                        class="text-xs sm:text-sm text-slate-200 hover:text-ldr-gold transition font-medium">
                        Public Website
                    </a>

                    @auth
                        <div class="relative" @click.outside="userMenuOpen = false">
                            <button type="button" @click="userMenuOpen = !userMenuOpen"
                                class="flex items-center gap-2 bg-white/10 hover:bg-white/15 px-3 py-1.5 rounded-lg text-sm font-medium transition">
                                <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                                <span class="sm:hidden">Account</span>
                                <svg class="w-4 h-4 text-ldr-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div x-show="userMenuOpen" x-transition x-cloak
                                class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-200 py-2 text-slate-700 z-50">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <div class="text-xs text-slate-400">Signed in as</div>
                                    <div class="text-sm font-semibold text-ldr-navy truncate">{{ auth()->user()->email }}</div>
                                </div>
                                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 font-medium transition">
                                        Sign Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Shri L.D. Ramawat Travels Management System &bull; Phase 0 Foundation
        </footer>
    </div>
</body>
</html>
