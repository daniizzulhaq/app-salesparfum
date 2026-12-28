<x-layouts.app title="Target">
    <x-page-header title="Target" subtitle="Target omzet bulanan tiap karyawan" />

    <x-month-switcher :$month route="admin.targets.index" class="mb-5 max-w-3xl" />

    @if ($employees->isEmpty())
        <x-empty-state title="Belum ada karyawan aktif" icon="users">Tambahkan karyawan lebih dulu, lalu atur targetnya.</x-empty-state>
    @else
        <form method="POST" action="{{ route('admin.targets.update') }}" class="max-w-3xl">
            @csrf
            @method('PUT')
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <ul class="divide-y divide-ink/15 border-y border-ink/15">
                @foreach ($employees as $employee)
                    @php
                        $row = $progress->get($employee->id);
                    @endphp
                    <li class="flex items-center gap-4 py-4">
                        <x-bottle :percent="$row['percent'] ?? 0" :label="'Progres '.$employee->name" class="h-24 w-auto" />
                        <div class="min-w-0 flex-1">
                            <x-input :name="'amounts['.$employee->id.']'" :label="$employee->name" money :value="$row['target'] ?? null" placeholder="Belum diatur" />
                            @if ($row)
                                <p class="mt-1.5 text-sm text-ink-soft">Tercapai @rupiah($row['omzet'])</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-ink-soft">Kosongkan isian untuk menghapus target.</p>
            <x-button class="mt-5 w-full md:w-auto">Simpan target</x-button>
        </form>
    @endif
</x-layouts.app>
