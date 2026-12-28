@props(['title', 'nav' => true])
@php($user = auth()->user())
<x-layouts.base :$title>
    <a href="#konten" class="sr-only z-50 rounded-xl bg-white px-4 py-3 font-semibold text-plum focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Lewati ke konten</a>
    <x-sidebar :$user />
    <div class="md:ml-60">
        <header class="flex h-[76px] items-center justify-between gap-3 border-b border-ink/[0.07] bg-white px-4 md:px-8 lg:px-10">
            <div class="hidden items-center gap-2 text-xs text-ink-soft md:flex"><span>Workspace</span><x-icon name="chevron-right" size="size-3" /><span class="font-medium text-ink">{{ $title }}</span></div>
            <a href="{{ route($user->isSuperAdmin() ? 'admin.dashboard' : 'sales.home') }}" class="md:hidden"><x-brand /></a>
            <div class="flex items-center gap-4">
                <span class="hidden items-center gap-2 text-xs text-ink-soft sm:flex"><x-icon name="calendar" size="size-4" />{{ now()->translatedFormat('d M Y') }}</span>
                <span class="hidden h-6 w-px bg-ink/10 sm:block"></span>
                <a href="{{ route('profile.show') }}" aria-label="Buka profil {{ $user->name }}" class="flex items-center gap-2.5 rounded-lg">
                    <span class="flex size-9 items-center justify-center rounded-full border border-plum/10 bg-plum-soft text-xs font-bold text-plum">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}</span>
                    <span class="hidden text-xs font-semibold lg:block">{{ $user->name }}</span>
                </a>
            </div>
        </header>
        <main id="konten" tabindex="-1" @class(['px-4 pt-6 outline-none md:px-8 md:pt-8 lg:px-10', 'pb-28 md:pb-10' => $nav, 'pb-0' => ! $nav])>
            <div class="mx-auto max-w-[1440px]">{{ $slot }}</div>
            @if ($nav)<footer class="mt-10 flex flex-wrap items-center justify-between gap-2 border-t border-ink/[0.07] pt-5 text-[10px] text-ink-soft"><span>CASINDO · Kelola penjualan dengan mudah.</span><span>{{ now()->year }}</span></footer>@endif
        </main>
    </div>
    @if ($nav)<x-bottom-nav :$user />@endif
</x-layouts.base>
