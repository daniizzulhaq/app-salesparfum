@props(['title', 'subtitle' => null, 'back' => null])

<header {{ $attributes->class('mb-5 flex items-center gap-2 md:mb-8') }}>
    @if ($back)
        <a href="{{ $back }}" aria-label="Kembali" class="-ml-2 flex size-11 items-center justify-center rounded-xl text-plum hover:bg-plum-soft"><x-icon name="chevron-left" /></a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 class="text-2xl font-semibold md:text-[28px]">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-2 text-sm text-ink-soft">{{ $subtitle }}</p>
        @endif
    </div>
    {{ $slot }}
</header>
