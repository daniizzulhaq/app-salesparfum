@props(['user'])

<nav aria-label="Menu bawah" class="fixed inset-x-0 bottom-0 z-30 border-t border-ink/10 bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
    @if ($user->isSuperAdmin())
        <div class="flex px-1">
            @foreach (\App\Support\AdminMenu::primary() as $item)
                <x-bottom-nav-item :href="route($item['route'])" :icon="$item['icon']" :label="$item['label']" :active="request()->routeIs($item['active'])" />
            @endforeach
            <x-bottom-nav-item :href="route('admin.more')" icon="menu" label="Lainnya" :active="request()->routeIs('admin.more', 'profile.*', ...array_column(\App\Support\AdminMenu::secondary(), 'active'))" />
        </div>
    @else
        {{-- Sisi kiri dan kanan sama lebar supaya Jual tepat di tengah, terjangkau kedua jempol. --}}
        <div class="mx-auto grid max-w-xl grid-cols-[1fr_auto_1fr] px-1">
            <div class="flex">
                <x-bottom-nav-item :href="route('sales.home')" icon="house" label="Beranda" :active="request()->routeIs('sales.home')" />
            </div>
            <a href="{{ route('sales.field-reports.create') }}" @if (request()->routeIs('sales.field-reports.create')) aria-current="page" @endif class="-mt-5 flex w-20 flex-col items-center gap-1 rounded-2xl pb-2 text-xs font-bold text-plum">
                <span class="flex size-14 items-center justify-center rounded-full bg-plum text-white shadow-float ring-4 ring-white"><x-icon name="plus" size="size-7" /></span>
                Lapor
            </a>
            <div class="flex">
                <x-bottom-nav-item :href="route('sales.field-reports.index')" icon="history" label="Laporan" :active="request()->routeIs('sales.field-reports.*')" />
                <x-bottom-nav-item :href="route('profile.show')" icon="user" label="Profil" :active="request()->routeIs('profile.*')" />
            </div>
        </div>
    @endif
</nav>
