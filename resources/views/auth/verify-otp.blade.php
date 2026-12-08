@extends('layouts.auth')

@section('title', 'Email OTP Verification - Shri L.D. Ramawat Travels')
@section('heading', 'Verify Login Code')
@section('subheading', 'Enter the one-time verification code sent to your email')

@section('content')
    <div class="space-y-5" x-data="{ cooldown: {{ (int) ($cooldownSeconds ?? 0) }} }"
         x-init="if (cooldown > 0) { const t = setInterval(() => { if (cooldown > 0) cooldown--; else clearInterval(t); }, 1000); }">
        <p class="text-sm text-slate-600 leading-relaxed">
            A {{ $otpLength ?? 6 }}-digit verification code was sent to <span class="font-semibold text-ldr-navy">{{ $email }}</span>.
        </p>

        <form method="POST" action="{{ route('otp.verify.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="otp" class="block text-sm font-semibold text-slate-700 mb-1.5">Verification Code</label>
                <input id="otp" type="text" name="otp" inputmode="numeric" pattern="[0-9]*"
                    maxlength="{{ $otpLength ?? 6 }}" required autofocus autocomplete="one-time-code"
                    placeholder="{{ str_repeat('0', $otpLength ?? 6) }}"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-center text-xl font-bold tracking-[0.4em] text-ldr-navy focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white font-semibold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
                Verify &amp; Continue
            </button>
        </form>

        <div class="flex items-center justify-between pt-3 border-t border-slate-100">
            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <button type="submit" :disabled="cooldown > 0"
                    :class="cooldown > 0 ? 'opacity-50 cursor-not-allowed' : 'hover:text-ldr-gold-dark cursor-pointer'"
                    class="text-xs font-semibold text-ldr-navy transition">
                    <span x-show="cooldown === 0">Resend verification code</span>
                    <span x-show="cooldown > 0" x-cloak>Resend available in <span x-text="cooldown"></span>s</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-red-600 transition cursor-pointer">
                    Sign out
                </button>
            </form>
        </div>
    </div>
@endsection
