@extends('layouts.auth')

@section('title', 'Verify Email - Shri L.D. Ramawat Travels')
@section('heading', 'Verify Your Email Address')
@section('subheading', 'Confirm your email address to activate full staff access')

@section('content')
    <div class="space-y-5">
        <p class="text-sm text-slate-600 leading-relaxed">
            Please verify your email address by clicking the link we sent to your inbox. If you did not receive the email, you can request a new verification link below.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                A new verification link has been sent to your email address.
            </div>
        @endif

        <div class="flex items-center justify-between gap-4 pt-2">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit"
                    class="rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white font-semibold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
                    Resend Verification Email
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
