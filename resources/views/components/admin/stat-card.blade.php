@props([
    'label',
    'value',
    'subtext' => null,
    'tone' => 'blue',
    'href' => null,
    'iconName' => null,
])

@php
    $tones = [
        'blue' => ['bg' => 'bg-blue-500/10 text-blue-600 ring-blue-500/20', 'line' => '#3B82F6', 'icon' => 'analytics'],
        'indigo' => ['bg' => 'bg-indigo-500/10 text-indigo-600 ring-indigo-500/20', 'line' => '#6366F1', 'icon' => 'account_balance'],
        'emerald' => ['bg' => 'bg-emerald-500/10 text-emerald-600 ring-emerald-500/20', 'line' => '#10B981', 'icon' => 'payments'],
        'amber' => ['bg' => 'bg-amber-500/10 text-amber-600 ring-amber-500/20', 'line' => '#F59E0B', 'icon' => 'receipt_long'],
        'navy' => ['bg' => 'bg-ldr-navy/10 text-ldr-navy ring-ldr-navy/20', 'line' => '#0F2744', 'icon' => 'account_balance_wallet'],
        'rose' => ['bg' => 'bg-rose-500/10 text-rose-600 ring-rose-500/20', 'line' => '#F43F5E', 'icon' => 'pending_actions'],
    ];
    $style = $tones[$tone] ?? $tones['blue'];
    $resolvedIcon = $iconName ?: $style['icon'];
@endphp

<div class="relative overflow-hidden rounded-2xl bg-white/95 backdrop-blur border border-sky-100 shadow-sm hover:shadow-md transition-all p-5 flex flex-col justify-between">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 ring-1 {{ $style['bg'] }}">
                @if(isset($icon) && trim((string) $icon) !== '')
                    {{ $icon }}
                @else
                    <span class="material-symbols-rounded text-[23px]" aria-hidden="true">{{ $resolvedIcon }}</span>
                @endif
            </div>
            <div class="min-w-0">
                <div class="text-2xl font-bold tracking-tight text-ldr-navy truncate">{{ $value }}</div>
                <div class="text-xs font-semibold text-slate-500 mt-0.5 truncate">{{ $label }}</div>
            </div>
        </div>
        @if($href)
            <a href="{{ $href }}" class="text-xs font-semibold text-sky-600 hover:text-ldr-navy shrink-0">View &rarr;</a>
        @endif
    </div>

    <div class="mt-4 flex items-end justify-between gap-2">
        <div class="text-xs text-slate-500 truncate">{{ $subtext }}</div>
        <svg class="w-20 h-6 shrink-0 opacity-75" viewBox="0 0 80 24" fill="none" aria-hidden="true">
            <path d="M2 20 C 14 19, 20 12, 30 14 C 40 16, 48 6, 58 9 C 66 11, 72 4, 78 3"
                  stroke="{{ $style['line'] }}" stroke-width="2" stroke-linecap="round" fill="none"/>
        </svg>
    </div>
</div>
