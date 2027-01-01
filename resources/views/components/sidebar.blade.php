@props(['user'])
@php
    $admin = $user->isSuperAdmin();
    $groups = $admin ? [
        'Ruang kerja' => \App\Support\AdminMenu::primary(),
        'Kelola bisnis' => \App\Support\AdminMenu::secondary(),
    ] : ['Ruang kerja' => [
        ['route' => 'sales.home', 'active' => 'sales.home', 'label' => 'Ringkasan', 'icon' => 'layout-dashboard'],
        ['route' => 'sales.field-reports.create', 'active' => 'sales.field-reports.create', 'label' => 'Isi laporan', 'icon' => 'plus'],
        ['route' => 'sales.field-reports.index', 'active' => ['sales.field-reports.index', 'sales.field-reports.show', 'sales.field-reports.edit'], 'label' => 'Laporan lapangan', 'icon' => 'file-text'],
        ['route' => 'sales.earnings', 'active' => 'sales.earnings', 'label' => 'Pendapatan saya', 'icon' => 'hand-coins'],
    ]];
@endphp
<aside class="app-sidebar on-plum fixed inset-y-0 left-0 z-30 hidden w-60 flex-col overflow-y-auto px-4 py-7 text-white md:flex">
    <a href="{{ route($admin ? 'admin.dashboard' : 'sales.home') }}" class="mb-9 px-2"><x-brand light /></a>
    <div class="mb-7 flex items-center gap-3 rounded-xl border border-white/10 bg-white/5 px-3 py-3">
        <span class="flex size-8 items-center justify-center rounded-lg bg-white/10 text-[#D7E7B5]"><x-icon name="shopping-bag" size="size-4" /></span>
        <div><p class="text-xs font-semibold">Penjualan parfum</p><p class="mt-0.5 text-[10px] text-white/45">{{ $admin ? 'Workspace Admin' : 'Workspace sales' }}</p></div>
    </div>
    <nav aria-label="Menu utama" class="flex-1 space-y-7">
        @foreach ($groups as $label => $items)
            <div>
                <p class="mb-3 px-3 text-[9px] font-medium uppercase tracking-[0.18em] text-white/40">{{ $label }}</p>
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        <li><a href="{{ route($item['route']) }}" @if (request()->routeIs($item['active'])) aria-current="page" @endif @class(['nav-link', 'bg-[#DDEACD] text-[#214032]' => request()->routeIs($item['active']), 'text-white/65 hover:bg-white/10 hover:text-white' => ! request()->routeIs($item['active'])])><x-icon :name="$item['icon']" size="size-[18px]" />{{ $item['label'] }}@if (request()->routeIs($item['active']))<span class="ml-auto size-1.5 rounded-full bg-plum"></span>@endif</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
    <div class="mt-8 rounded-xl border border-white/10 p-4">
        <span class="mb-2 block text-[10px] uppercase tracking-widest text-[#D7E7B5]">Lebih rapi, lebih mudah</span>
        <p class="text-xs leading-relaxed text-white/60">Setiap penjualan tercatat.<br>Setiap progres terlihat.</p>
    </div>
    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif class="mt-5 flex items-center gap-3 rounded-lg border-t border-white/10 px-2 pt-5">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#DDEACD] text-xs font-semibold text-plum-deep">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 2)) }}</span>
        <span class="min-w-0 flex-1"><span class="block truncate text-xs font-semibold">{{ $user->name }}</span><span class="mt-1 block text-[10px] text-white/45">{{ $admin ? 'Super admin' : 'Sales' }}</span></span>
        <x-icon name="chevron-right" size="size-4" class="text-white/45" />
    </a>
</aside>
