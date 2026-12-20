@props([
    'action',
    'method' => 'DELETE',
    'title' => 'Confirm Action',
    'message' => 'Are you sure you want to continue?',
    'buttonText' => 'Confirm',
    'buttonClass' => 'bg-rose-600 hover:bg-rose-700 text-white',
    'triggerText' => 'Delete',
    'triggerClass' => 'text-rose-600 hover:text-rose-800 text-xs font-semibold',
])

<div x-data="{ open: false, submitting: false }" class="inline-block">
    <button type="button" @click="open = true" class="{{ $triggerClass }}">
        {{ $triggerText }}
    </button>

    <div x-show="open" x-transition.opacity x-cloak @keydown.escape.window="open = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs text-left">
        <div @click.outside="open = false" class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 p-6">
            <h3 class="text-base font-bold text-ldr-navy">{{ $title }}</h3>
            <p class="text-sm text-slate-600 mt-2 whitespace-normal">{{ $message }}</p>

            {{ $slot }}

            <div class="mt-5 flex items-center justify-end gap-3">
                <button type="button" @click="open = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </button>
                <form method="POST" action="{{ $action }}" @submit="submitting = true">
                    @csrf
                    @if(strtoupper($method) !== 'POST')
                        @method($method)
                    @endif
                    <button type="submit" :disabled="submitting"
                            class="px-4 py-2 rounded-xl text-sm font-semibold transition disabled:opacity-60 {{ $buttonClass }}">
                        <span x-show="!submitting">{{ $buttonText }}</span>
                        <span x-show="submitting">Processing...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
