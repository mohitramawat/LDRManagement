@extends('layouts.auth')

@section('title', 'Staff Login - Shri L.D. Ramawat Travels')
@section('heading', 'Staff Sign In')
@section('subheading', 'Authorized personnel only — internal management access')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ showPassword: false }">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                placeholder="staff@ldramawat.com"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-semibold text-slate-700">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-ldr-navy hover:text-ldr-gold-dark transition">
                        Forgot password?
                    </a>
                @endif
            </div>
            <div class="relative">
                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password"
                    placeholder="Enter your password"
                    class="w-full rounded-xl border border-slate-300 px-4 py-2.5 pr-16 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
                <button type="button" @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-slate-500 hover:text-ldr-navy">
                    <span x-text="showPassword ? 'Hide' : 'Show'">Show</span>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input id="remember" type="checkbox" name="remember"
                    class="rounded border-slate-300 text-ldr-navy focus:ring-ldr-navy">
                <span>Keep me signed in</span>
            </label>
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white font-semibold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
            Sign In to Portal
        </button>
    </form>
@endsection
