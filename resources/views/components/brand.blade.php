@props(['light' => false])
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <span @class(['flex size-9 shrink-0 items-center justify-center rounded-xl', 'bg-white/10 text-[#D7E7B5]' => $light, 'bg-plum text-[#E3EDCD]' => ! $light])><svg viewBox="0 0 32 32" fill="none" class="size-6" aria-hidden="true"><path d="M23 8a11 11 0 1 0 0 16" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M18 12h8m-10 4h8m-6 4h8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>
    <span class="text-lg font-bold tracking-[0.1em]">CASINDO<span class="text-amber">.</span></span>
</span>
