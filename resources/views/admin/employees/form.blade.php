@php
    $title = $employee->exists ? $employee->name : 'Tambah karyawan';
@endphp

<x-layouts.app :$title>
    <x-page-header :$title :back="route('admin.employees.index')" />

    <div class="grid max-w-3xl gap-10">
        <form method="POST" action="{{ $employee->exists ? route('admin.employees.update', $employee) : route('admin.employees.store') }}" class="grid gap-5">
            @csrf
            @if ($employee->exists)
                @method('PUT')
            @endif
            <x-input name="name" label="Nama" :value="$employee->name ?? null" required maxlength="255" autocomplete="off" />
            <x-input name="username" label="Username" :value="$employee->username ?? null" hint="Dipakai untuk masuk. Huruf kecil dan angka, tanpa spasi." required maxlength="50" autocomplete="off" autocapitalize="none" spellcheck="false" />
            <x-input name="phone" label="Nomor WA" type="tel" :value="$employee->phone ?? null" optional maxlength="20" autocomplete="off" />
            @unless ($employee->exists)
                <x-input name="password" label="Password" type="password" hint="Minimal 8 karakter. Karyawan bisa menggantinya di menu Profil." required minlength="8" maxlength="72" autocomplete="new-password" />
            @endunless
            <x-toggle name="is_active" label="Aktif" hint="Karyawan nonaktif tidak bisa masuk." :checked="(bool) old('is_active', $employee->is_active)" />
            <x-button class="md:justify-self-start">Simpan karyawan</x-button>
        </form>

        @if ($employee->exists)
            <x-card>
                <h2 class="text-lg">Reset password</h2>
                <p class="mt-1 text-ink-soft">{{ $employee->name }} otomatis keluar dari semua perangkat.</p>
                <form method="POST" action="{{ route('admin.employees.password', $employee) }}" class="mt-4 grid gap-5">
                    @csrf
                    @method('PUT')
                    <x-input name="new_password" label="Password baru" type="password" hint="Minimal 8 karakter." required minlength="8" maxlength="72" autocomplete="new-password" />
                    <x-button variant="secondary" class="md:justify-self-start">Reset password</x-button>
                </form>
            </x-card>

            @if ($hasHistory)
                <p class="text-ink-soft">Karyawan ini punya riwayat kerja, jadi hanya bisa dinonaktifkan.</p>
            @else
                <div>
                    <x-button type="button" variant="secondary" icon="trash-2" class="!text-rose-deep" onclick="document.getElementById('hapus').showModal()">Hapus karyawan</x-button>
                    <x-confirm id="hapus" title="Hapus karyawan ini?" :action="route('admin.employees.destroy', $employee)" method="DELETE" confirm="Hapus" variant="danger">Akun {{ $employee->name }} dihapus permanen.</x-confirm>
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
