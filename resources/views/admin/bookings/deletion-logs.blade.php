@extends('layouts.admin')

@section('title', 'Booking Deletion Logs - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <a href="{{ route('admin.bookings.index') }}" class="hover:text-ldr-navy">Bookings</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Deletion Logs</span>
@endsection

@section('content')
    <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h1 class="text-base font-extrabold text-ldr-navy">Non-Financial Booking Deletion Audit Log</h1>
                <p class="text-xs text-slate-500">Permanent deletion records preserved without reintroducing financial entries.</p>
            </div>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">&larr; Back to Bookings</a>
        </div>

        @if($deletionLogs->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Deleted Booking Ref</th>
                            <th class="px-5 py-3 text-left font-semibold">Deleted By</th>
                            <th class="px-5 py-3 text-left font-semibold">Deleted At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($deletionLogs as $log)
                            <tr>
                                <td class="px-5 py-3 font-bold text-ldr-navy">{{ $log->booking_reference }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->deletedBy?->name ?? 'Admin #' . $log->deleted_by }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->deleted_at?->format('d M Y, h:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($deletionLogs->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">{{ $deletionLogs->links() }}</div>
            @endif
        @else
            <x-admin.empty-state title="No booking deletions recorded" description="Deleted bookings appear in this non-financial audit log." />
        @endif
    </div>
@endsection
