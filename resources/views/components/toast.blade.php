@php
    $initial = session('toast') ? ['message' => session('toast'), 'type' => session('toast_type', 'success')] : null;
@endphp

{{-- Server: ->with('toast', 'Disimpan'). Alpine: $dispatch('toast', { message: 'Disimpan' }). --}}
<div x-data="toaster(@js($initial))" x-on:toast.window="show($event.detail)" role="status" aria-live="polite" class="pointer-events-none fixed inset-x-4 top-[calc(1rem+env(safe-area-inset-top))] z-50 flex justify-center">
    <div x-show="open" x-cloak x-transition.opacity.duration.200ms class="pointer-events-auto flex min-h-12 max-w-sm items-center gap-3 rounded-xl py-1 pl-4 pr-1 font-medium text-white shadow-float" x-bind:class="type === 'error' ? 'bg-rose-deep' : 'bg-ink'">
        <x-icon name="check" size="size-5" x-show="type !== 'error'" />
        <x-icon name="circle-alert" size="size-5" x-show="type === 'error'" />
        <span x-text="message"></span>
        <button type="button" x-on:click="open = false" aria-label="Tutup pesan" class="on-plum flex size-11 items-center justify-center rounded-lg text-white/80 hover:text-white">
            <x-icon name="x" size="size-5" />
        </button>
    </div>
</div>
