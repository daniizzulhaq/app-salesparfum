@php
    $items = [
        ...\App\Support\AdminMenu::secondary(),
        ['route' => 'profile.show', 'label' => 'Profil', 'icon' => 'user', 'hint' => 'Ganti password dan keluar'],
    ];
@endphp

<x-layouts.app title="Lainnya">
    <x-page-header title="Lainnya" />

    <ul class="divide-y divide-ink/10 overflow-hidden rounded-2xl bg-white">
        @foreach ($items as $item)
            <li>
                <a href="{{ route($item['route']) }}" class="flex min-h-[4.5rem] items-center gap-4 px-4 -outline-offset-4 active:bg-plum-soft">
                    <x-icon :name="$item['icon']" class="text-plum" />
                    <span class="flex-1">
                        <span class="block font-semibold">{{ $item['label'] }}</span>
                        <span class="block text-sm text-ink-soft">{{ $item['hint'] }}</span>
                    </span>
                    <x-icon name="chevron-right" size="size-5" class="text-ink-soft" />
                </a>
            </li>
        @endforeach
    </ul>
</x-layouts.app>
