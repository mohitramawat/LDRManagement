@extends('layouts.auth')

@section('title', 'Set New Password - Shri L.D. Ramawat Travels')
@section('heading', 'Set New Password')
@section('subheading', 'Choose a strong password for your staff account')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">New Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-ldr-navy focus:outline-none focus:ring-2 focus:ring-ldr-navy/20">
        </div>

        <button type="submit"
            class="w-full rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white font-semibold py-2.5 px-4 text-sm shadow-sm transition cursor-pointer">
            Reset Password
        </button>
    </form>
@endsection
