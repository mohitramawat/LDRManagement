@props([
    'variant' => 'slate',
])

@php
    $classes = match ($variant) {
        'emerald', 'active', 'finalized', 'settled', 'resolved', 'direct_office' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'blue', 'agent', 'office_agency' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        'indigo', 'online_platform' => 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200',
        'amber', 'pending', 'draft', 'reopened', 'unallocated', 'not_settled', 'other_office' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'rose', 'inactive', 'reversal', 'direct_owner_driver' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
        'navy' => 'bg-ldr-navy/10 text-ldr-navy ring-1 ring-ldr-navy/20',
        default => 'bg-slate-100 text-slate-700 ring-1 ring-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {$classes}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
    {{ $slot }}
</span>
