@php($title = $store->exists ? 'Ubah data toko' : 'Tambah toko')
<x-layouts.app :$title>
    <x-page-header :$title :back="route('admin.stores.index')" subtitle="Data toko aktif dengan kode nota dapat dicari oleh sales." />
    <form method="POST" action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}" class="surface grid max-w-3xl gap-5 p-5 sm:p-6">
        @csrf @if ($store->exists) @method('PUT') @endif
        <x-input name="name" label="NAMA TOKO / AGEN" :value="$store->name" required maxlength="160" class="uppercase" oninput="this.value = this.value.toUpperCase()" />
        <x-input name="note_no" label="Kode / nomor nota" :value="$store->note_no" optional maxlength="80" hint="Unik untuk setiap toko. Kode 00 khusus toko belum terdaftar; kosongkan jika belum ditetapkan." />
        <x-textarea name="address" label="Alamat lengkap" :value="$store->address" required maxlength="500" rows="3" />
        <div class="grid gap-5 sm:grid-cols-2"><x-input name="village" label="Kelurahan / desa" :value="$store->village" required maxlength="100" /><x-input name="district" label="Kecamatan" :value="$store->district" required maxlength="100" /></div>
        <x-input name="city" label="Kota / kabupaten" :value="$store->city" required maxlength="100" />
        <x-toggle name="is_active" label="Toko aktif" hint="Toko nonaktif tidak muncul dalam pencarian sales. Riwayat laporan tetap tersimpan." :checked="(bool) old('is_active', $store->is_active)" />
        <x-button class="sm:justify-self-start">Simpan data toko</x-button>
    </form>
</x-layouts.app>
