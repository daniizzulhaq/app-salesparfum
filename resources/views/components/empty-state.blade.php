@props(['title', 'icon' => 'receipt-text', 'action' => null])

<div {{ $attributes->class('flex flex-col items-center rounded-2xl border border-dashed border-ink/15 bg-white px-6 py-12 text-center') }}>
    <span class="flex size-14 items-center justify-center rounded-2xl bg-plum-soft"><x-icon :name="$icon" size="size-6" class="text-plum" /></span>
    <p class="mt-3 font-display text-lg font-semibold">{{ $title }}</p>
    <p class="mt-1 max-w-sm text-ink-soft">{{ $slot }}</p>
    @if ($action)
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
