@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div x-show="{{ $name }}"
     x-transition.opacity
     x-cloak
     @keydown.escape.window="{{ $name }} = false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
    <div @click.outside="{{ $name }} = false"
         class="w-full {{ $maxWidth }} bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-base font-bold text-ldr-navy">{{ $title }}</h3>
            <button type="button" @click="{{ $name }} = false"
                    class="text-slate-400 hover:text-slate-700 p-1 rounded-lg transition" aria-label="Close modal">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="p-6 overflow-y-auto">
            {{ $slot }}
        </div>
    </div>
</div>
