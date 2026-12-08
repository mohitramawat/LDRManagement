@extends('layouts.auth')

@section('title', 'Forgot Password - Shri L.D. Ramawat Travels')
@section('heading', 'Reset Your Password')
@section('subheading', 'Enter your staff email to receive a password reset link')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                placeholder="staff@ldramawat.com"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white font-semibold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
            Email Password Reset Link
        </button>

        <div class="text-center pt-1">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-600 hover:text-ldr-navy transition">
                Back to Sign In
            </a>
        </div>
    </form>
@endsection
