@extends('layouts.app')

@section('title', 'Dashboard - LDR Travels Management System')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-6">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-ldr-navy/10 text-ldr-navy mb-2">
                        Phase 0.1 Authentication Foundation
                    </span>
                    <h1 class="text-2xl font-bold text-ldr-navy">Welcome, {{ auth()->user()->name }}</h1>
                    <p class="text-sm text-slate-600 mt-1">
                        You are signed in to the Shri L.D. Ramawat Travels internal management portal.
                    </p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-ldr-navy hover:bg-ldr-navy-dark text-white text-sm font-semibold transition">
                        Sign Out
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div class="rounded-xl bg-ldr-surface p-4 border border-slate-200">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Account Email</div>
                    <div class="text-sm font-bold text-ldr-navy mt-1">{{ auth()->user()->email }}</div>
                </div>

                <div class="rounded-xl bg-ldr-surface p-4 border border-slate-200">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Assigned Role(s)</div>
                    <div class="text-sm font-bold text-ldr-navy mt-1">
                        @if(auth()->user()->getRoleNames()->isNotEmpty())
                            {{ auth()->user()->getRoleNames()->join(', ') }}
                        @else
                            <span class="text-slate-500 font-normal">No role assigned yet</span>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl bg-ldr-surface p-4 border border-slate-200">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Email OTP Status</div>
                    <div class="text-sm font-bold text-ldr-navy mt-1">
                        {{ config('otp.enabled') ? 'Enabled (Verified for session)' : 'Disabled (Optional)' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
