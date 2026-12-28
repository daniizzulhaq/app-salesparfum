<x-layouts.app title="Karyawan">
    <x-page-header title="Karyawan">
        <x-button :href="route('admin.employees.create')" icon="plus">Tambah</x-button>
    </x-page-header>

    @if ($employees->isEmpty())
        <x-empty-state title="Belum ada karyawan" icon="users">Tambahkan akun supaya sales bisa masuk dan mencatat penjualan.</x-empty-state>
    @else
        <ul class="max-w-3xl divide-y divide-ink/10 overflow-hidden rounded-2xl bg-white">
            @foreach ($employees as $employee)
                <li>
                    <a href="{{ route('admin.employees.edit', $employee) }}" class="flex min-h-[4.5rem] items-center gap-4 px-4 -outline-offset-4 transition-colors hover:bg-plum-soft/40 md:px-6">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $employee->name }}</span>
                            <span class="block truncate text-sm text-ink-soft">{{ $employee->username }}{{ $employee->phone ? ', WA '.$employee->phone : '' }}</span>
                        </span>
                        @unless ($employee->is_active)
                            <x-badge tone="muted">Nonaktif</x-badge>
                        @endunless
                        <x-icon name="chevron-right" size="size-5" class="text-ink-soft" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
