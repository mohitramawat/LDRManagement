@extends('layouts.admin')

@section('title', 'Owner Details - ' . $owner->name)

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.bus-owners.index') }}" class="hover:text-ldr-navy">Bus Owners</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">{{ $owner->name }}</span>
@endsection

@section('content')
    <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-xl font-extrabold text-ldr-navy">{{ $owner->name }}</h1>
                <x-admin.status-badge :variant="$owner->is_active ? 'active' : 'inactive'">{{ $owner->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
            </div>
            <div class="text-xs text-slate-500 mt-1 space-x-3">
                <span>Phone: {{ $owner->phone ?? '—' }}</span>
                @if($owner->alternate_phone)<span>Alt: {{ $owner->alternate_phone }}</span>@endif
                @if($owner->email)<span>Email: {{ $owner->email }}</span>@endif
                @if($owner->address)<span>Address: {{ $owner->address }}</span>@endif
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.owner-ledgers.show', $owner) }}" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold hover:bg-ldr-navy-dark">
                Open Owner Ledger &rarr;
            </a>
        </div>
    </div>

    <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-bold text-ldr-navy">Assigned Buses ({{ $owner->buses->count() }})</h2>
        </div>
        @if($owner->buses->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach($owner->buses as $bus)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <div>
                            <a href="{{ route('admin.buses.show', $bus) }}" class="font-bold text-sm text-ldr-navy hover:underline">{{ $bus->bus_number }}</a>
                            <div class="text-[11px] text-slate-500">Internal ID #{{ $bus->id }}</div>
                        </div>
                        <x-admin.status-badge :variant="$bus->is_active ? 'active' : 'inactive'">{{ $bus->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                    </div>
                @endforeach
            </div>
        @else
            <x-admin.empty-state title="No buses assigned" description="Assign a bus to this owner from Bus Management." />
        @endif
    </div>
@endsection
