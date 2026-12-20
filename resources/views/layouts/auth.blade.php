<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Staff Sign In - Shri L.D. Ramawat Travels')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ldr-surface text-slate-800 antialiased flex flex-col justify-between">
    <!-- Top Accent Bar -->
    <div class="h-1.5 w-full bg-gradient-to-r from-ldr-navy via-ldr-gold to-ldr-navy"></div>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <!-- Brand Header -->
            <div class="text-center mb-8">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                    <img src="{{ asset('assets/images/sldr-logo-web.png') }}" alt="Shri L.D. Ramawat Travels"
                         class="w-14 h-14 rounded-full object-contain bg-white shadow-md border border-ldr-gold/40">
                    <div class="text-left">
                        <div class="text-xl font-bold text-ldr-navy tracking-tight">Shri L.D. Ramawat Travels</div>
                        <div class="text-xs font-semibold uppercase tracking-widest text-ldr-gold-dark">Management Portal</div>
                    </div>
                </a>
            </div>

            <!-- Card -->
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200/80 overflow-hidden">
                <div class="bg-ldr-navy px-6 py-4 border-b-2 border-ldr-gold">
                    <h1 class="text-lg font-bold text-white">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="text-xs text-slate-200 mt-0.5">@yield('subheading')</p>
                    @endif
                </div>

                <div class="p-6 sm:p-8">
                    @if (session('status'))
                        <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>

            <!-- Back to Public Site -->
            <div class="text-center mt-6">
                <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 hover:text-ldr-navy transition">
                    &larr; Return to Shri L.D. Ramawat Travels Website
                </a>
            </div>
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} Shri L.D. Ramawat Travels &bull; Internal Staff Access Only
    </footer>
</body>
</html>
