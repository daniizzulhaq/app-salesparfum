@php
    $title = $product->exists ? 'Ubah parfum' : 'Tambah parfum';
    $defaults = $product->exists
        ? $product->variants->map->only(['size_ml', 'price', 'cash_price', 'is_active'])->all()
        : array_map(fn (int $size): array => ['size_ml' => $size, 'price' => '', 'is_active' => true], [8, 20, 30]);
    $state = ['variants' => array_values(old('variants', $defaults)), 'errors' => (object) $errors->get('variants.*')];
@endphp

<x-layouts.app :$title>
    <x-page-header :$title :back="route('admin.products.index')" />

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="grid max-w-3xl gap-6">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif

        <x-input name="name" label="Jenis parfum" :value="$product->name" required maxlength="255" autocomplete="off" />
        <input type="hidden" name="category" value="lainnya">
        @if ($product->field_code)<p class="text-sm text-ink-soft">Kode jenis: <strong class="text-plum">{{ $product->field_code }}</strong>. Pencatatan sales tidak menggunakan nama aroma.</p>@endif
        <x-textarea name="description" label="Deskripsi" :value="$product->description" optional rows="2" maxlength="2000" />

        <fieldset x-data="productForm(@js($state))">
            <legend class="font-display text-lg font-semibold">Ukuran dan harga</legend>
            <p class="mb-3 text-sm text-ink-soft">Harga baru berlaku untuk penjualan berikutnya. Transaksi lama tidak berubah.</p>
            @error('variants')
                <p role="alert" class="mb-3 text-sm font-medium text-rose-deep">{{ $message }}</p>
            @enderror

            <div class="grid gap-3">
                <template x-for="(variant, index) in variants" x-bind:key="variant.key">
                    <div data-variant class="grid grid-cols-[5.5rem_1fr_auto] items-start gap-x-3 gap-y-2 rounded-2xl bg-white p-4">
                        <label>
                            <span class="mb-1.5 block text-sm font-semibold">Ukuran (ml)</span>
                            <input data-size type="number" inputmode="numeric" min="1" max="5000" required x-bind:name="`variants[${index}][size_ml]`" x-model="variant.size_ml" class="form-input min-h-12 w-full rounded-xl border-ink/40 text-base focus:border-plum focus:ring-1 focus:ring-plum">
                        </label>
                        <label class="relative">
                            <span class="mb-1.5 block text-sm font-semibold">Harga</span>
                            <span class="pointer-events-none absolute bottom-0 left-0 flex h-12 w-12 items-center justify-center font-medium text-ink-soft">Rp</span>
                            <input data-money inputmode="numeric" autocomplete="off" required x-bind:name="`variants[${index}][price]`" x-bind:value="formatMoney(variant.price)" x-on:input="variant.price = $event.target.value" class="form-input min-h-12 w-full rounded-xl border-ink/40 pl-12 text-base tabular-nums focus:border-plum focus:ring-1 focus:ring-plum">
                        </label>
                        <button type="button" x-on:click="remove(index)" x-show="variants.length > 1" x-bind:aria-label="`Hapus ukuran ${variant.size_ml} ml`" class="mt-6 flex size-12 items-center justify-center rounded-xl text-ink-soft hover:text-rose"><x-icon name="trash-2" size="size-5" /></button>
                        <label class="col-span-3 relative">
                            <span class="mb-1.5 block text-sm font-semibold">Harga cash langsung</span>
                            <span class="pointer-events-none absolute bottom-0 left-0 flex h-12 w-12 items-center justify-center text-ink-soft">Rp</span>
                            <input data-money inputmode="numeric" autocomplete="off" x-bind:name="`variants[${index}][cash_price]`" x-bind:value="formatMoney(variant.cash_price ?? '')" x-on:input="variant.cash_price = $event.target.value" class="form-input min-h-12 w-full rounded-lg border-ink/15 pl-12 text-base tabular-nums" />
                        </label>
                        <p x-show="error(index, 'size_ml') || error(index, 'price')" x-text="error(index, 'size_ml') || error(index, 'price')" class="col-span-3 text-sm font-medium text-rose-deep"></p>
                        <label class="col-span-3 flex min-h-tap cursor-pointer items-center gap-3">
                            <input type="checkbox" value="1" x-bind:name="`variants[${index}][is_active]`" x-model="variant.is_active" class="form-checkbox size-5 rounded border-ink/40 text-plum focus:ring-plum">
                            Dijual
                        </label>
                    </div>
                </template>
            </div>
            <x-button type="button" variant="ghost" icon="plus" class="mt-2" x-on:click="add()">Tambah ukuran</x-button>
        </fieldset>

        <div class="border-t border-ink/15 pt-2">
            <x-toggle name="is_active" label="Aktif" hint="Parfum nonaktif tidak muncul di menu Jual." :checked="(bool) old('is_active', $product->is_active)" />
        </div>

        <x-button class="md:justify-self-start">Simpan parfum</x-button>
    </form>

    @if ($product->exists)
        <div class="mt-10 max-w-3xl border-t border-ink/15 pt-6">
            @if ($hasBeenSold)
                <p class="text-ink-soft">Parfum ini sudah pernah terjual, jadi hanya bisa dinonaktifkan. Riwayat penjualannya tetap aman.</p>
            @else
                <x-button type="button" variant="secondary" icon="trash-2" class="!text-rose-deep" onclick="document.getElementById('hapus').showModal()">Hapus parfum</x-button>
                <x-confirm id="hapus" title="Hapus parfum ini?" :action="route('admin.products.destroy', $product)" method="DELETE" confirm="Hapus" variant="danger">{{ $product->name }} dan semua ukurannya dihapus permanen.</x-confirm>
            @endif
        </div>
    @endif
</x-layouts.app>
