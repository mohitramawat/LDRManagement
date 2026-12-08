<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Staff Sign In - Shri L.D. Ramawat Travels')</title>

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
                    <div class="w-12 h-12 rounded-xl bg-ldr-navy text-ldr-gold font-black text-xl flex items-center justify-center shadow-md border border-ldr-gold/40">
                        LD
                    </div>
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
