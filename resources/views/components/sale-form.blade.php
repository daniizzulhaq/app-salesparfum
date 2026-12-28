@props(['action', 'catalog', 'cart', 'back', 'title', 'sale' => null, 'token' => null, 'submit' => 'Simpan penjualan'])
@php
    $state = ['catalog' => $catalog, 'cart' => $cart, 'discount' => (string) old('discount', $sale?->discount ?: ''), 'method' => old('payment_method', $sale?->payment_method->value ?? '')];
    $itemsError = $errors->first('items') ?: $errors->first('items.*');
@endphp
<form method="POST" action="{{ $action }}" x-data="saleForm(@js($state))" class="flex min-h-[calc(100dvh-6.75rem)] flex-col">
    @csrf
    @if ($sale) @method('PUT') @else <input type="hidden" name="token" value="{{ $token }}"> @endif
    <template x-for="(line, index) in cart" x-bind:key="line.variant"><span hidden><input type="hidden" x-bind:name="`items[${index}][product_variant_id]`" x-bind:value="line.variant"><input type="hidden" x-bind:name="`items[${index}][qty]`" x-bind:value="line.qty"></span></template>
    <x-page-header :$title :$back subtitle="Pilih parfum, lengkapi pembayaran, lalu simpan penjualan." />
    <div class="mb-6 flex items-center gap-3 text-xs lg:hidden">
        <button type="button" x-on:click="show(true)" class="flex min-h-tap items-center gap-2 font-semibold" x-bind:class="picking ? 'text-plum' : 'text-ink-soft'"><span class="flex size-6 items-center justify-center rounded-full bg-plum-soft">1</span>Pilih produk</button>
        <span class="h-px w-8 bg-ink/15"></span>
        <button type="button" x-on:click="cart.length && show(false)" x-bind:disabled="!cart.length" class="flex min-h-tap items-center gap-2 font-semibold disabled:opacity-50" x-bind:class="!picking ? 'text-plum' : 'text-ink-soft'"><span class="flex size-6 items-center justify-center rounded-full bg-plum-soft">2</span>Pembayaran</button>
    </div>
    @if ($itemsError)<p role="alert" class="mb-4 flex gap-2 rounded-xl bg-rose-soft p-4 font-medium text-rose-deep"><x-icon name="circle-alert" size="size-5" />{{ $itemsError }}</p>@endif
    <div class="grid flex-1 content-start items-start gap-6 pb-8 lg:grid-cols-[minmax(0,1.2fr)_minmax(340px,1fr)]">
        <section x-show="picking" @if ($cart) x-cloak @endif aria-label="Pilih parfum" class="surface min-w-0 p-4 lg:!block lg:p-6">
            <div class="mb-5 flex items-center justify-between gap-3"><div><h2 class="text-base">Katalog parfum</h2><p class="mt-1 text-xs text-ink-soft">Pilih aroma dan ukuran yang terjual.</p></div><span class="rounded-lg bg-porcelain px-2.5 py-1.5 text-[10px] text-ink-soft">{{ $catalog->count() }} produk</span></div>
            @if ($catalog->isEmpty())
                <x-empty-state title="Belum ada parfum yang dijual" icon="spray-can">Minta owner menambahkan parfum lebih dulu.</x-empty-state>
            @else
                <div class="relative"><x-icon name="search" size="size-[18px]" class="pointer-events-none absolute left-3.5 top-3.5 text-ink-soft" /><input type="search" x-model="search" x-on:keydown.enter.prevent aria-label="Cari parfum" placeholder="Cari nama atau aroma parfum..." autocomplete="off" class="form-input min-h-12 w-full rounded-lg border-ink/15 bg-porcelain/50 pl-11 text-sm focus:border-plum focus:ring-1 focus:ring-plum"></div>
                <div role="group" aria-label="Kategori aroma" class="mt-4 flex gap-2 overflow-x-auto pb-2">
                    <template x-for="[value, label] in [['', 'Semua aroma'], ...categories]" x-bind:key="value"><button type="button" x-on:click="category = value" x-bind:aria-pressed="category === value" x-text="label" class="min-h-tap shrink-0 rounded-lg border px-3 text-xs font-medium" x-bind:class="category === value ? 'border-plum bg-plum-soft text-plum' : 'border-ink/10 bg-white text-ink-soft'"></button></template>
                </div>
                <ul class="mt-3 grid gap-3">
                    <template x-for="product in results" x-bind:key="product.id">
                        <li class="overflow-hidden rounded-xl border transition-colors" x-bind:class="openId === product.id ? 'border-plum/40 bg-plum-soft/20' : 'border-ink/10 bg-white'">
                            <button type="button" x-on:click="toggle(product)" x-bind:aria-expanded="openId === product.id" class="flex min-h-20 w-full items-center gap-3 p-3 text-left">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#F1F3EB] text-plum"><x-icon name="spray-can" size="size-6" /></span>
                                <span class="min-w-0 flex-1"><span class="block text-sm font-semibold" x-text="product.name"></span><span class="mt-1 block text-[11px] text-ink-soft" x-text="product.category_label"></span></span>
                                <span class="shrink-0 text-right"><span class="block text-[9px] text-ink-soft">Mulai dari</span><span class="money mt-1 block text-xs font-semibold" x-text="rupiah(Math.min(...product.variants.map(variant => variant.price)))"></span></span>
                                <x-icon name="plus" size="size-4" class="ml-1 text-plum" x-show="openId !== product.id" /><x-icon name="minus" size="size-4" class="ml-1 text-plum" x-show="openId === product.id" />
                            </button>
                            <template x-if="openId === product.id">
                                <div class="grid gap-4 border-t border-plum/10 p-4">
                                    <div><p class="mb-2 text-xs font-medium">Ukuran botol</p><div role="group" aria-label="Ukuran" class="flex flex-wrap gap-2"><template x-for="variant in product.variants" x-bind:key="variant.id"><button type="button" x-on:click="variantId = variant.id" x-bind:aria-pressed="variantId === variant.id" x-text="`${variant.size} ml`" class="min-h-tap rounded-lg border px-4 text-xs font-semibold" x-bind:class="variantId === variant.id ? 'border-plum bg-plum text-white' : 'border-ink/15 bg-white'"></button></template></div></div>
                                    <div class="flex items-center justify-between gap-2"><x-stepper x-model="qty" label="Jumlah botol" /><span class="money text-base font-semibold" x-text="rupiah(selected(product).price * qty)"></span></div>
                                    <x-button type="button" icon="plus" x-on:click="add(product)">Tambah ke penjualan</x-button>
                                </div>
                            </template>
                        </li>
                    </template>
                </ul>
                <div x-show="results.length === 0" x-cloak class="py-10 text-center text-sm text-ink-soft"><p class="font-semibold text-ink">Parfum tidak ditemukan</p><p class="mt-2">Coba kata lain atau pilih Semua aroma.</p></div>
            @endif
        </section>
        <section x-show="!picking" @if (!$cart) x-cloak @endif aria-label="Keranjang dan pembayaran" class="grid min-w-0 gap-5 lg:!grid">
            <div class="surface overflow-hidden">
                <div class="flex items-center justify-between border-b border-ink/[0.07] p-5"><h2 class="text-base">Ringkasan penjualan</h2><span class="rounded-lg bg-plum-soft px-2.5 py-1.5 text-[10px] font-semibold text-plum" x-text="`${bottles} botol`"></span></div>
                <div x-show="cart.length === 0" class="px-6 py-10 text-center"><span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-porcelain text-ink-soft"><x-icon name="shopping-bag" /></span><p class="mt-4 text-sm font-medium">Belum ada produk</p><p class="mt-2 text-xs leading-6 text-ink-soft">Pilih parfum dari katalog untuk<br>mulai mencatat penjualan.</p></div>
                <ul class="divide-y divide-ink/[0.07]">
                    <template x-for="(line, index) in cart" x-bind:key="line.variant">
                        <li class="p-4"><div class="flex items-start justify-between gap-2"><p class="pt-1"><span class="block text-sm font-semibold" x-text="`${line.name} ${line.size} ml`"></span><span class="mt-1 block text-[11px] text-ink-soft" x-text="`${rupiah(line.price)} per botol`"></span></p><button type="button" x-on:click="remove(index)" x-bind:aria-label="`Hapus ${line.name} ${line.size} ml dari keranjang`" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-ink-soft hover:bg-rose-soft hover:text-rose"><x-icon name="trash-2" size="size-4" /></button></div><div class="mt-3 flex items-center justify-between gap-2"><x-stepper x-model="line.qty" label="Jumlah botol" /><span class="money text-sm font-semibold" x-text="rupiah(line.price * line.qty)"></span></div></li>
                    </template>
                </ul>
                <div x-show="cart.length > 0" class="border-t border-ink/[0.07] px-4 lg:hidden"><x-button type="button" variant="ghost" icon="plus" block x-on:click="show(true)">Tambah parfum lain</x-button></div>
            </div>
            <div class="surface grid gap-5 p-5">
                <fieldset><legend class="mb-3 text-sm font-semibold">Metode pembayaran</legend><div class="grid grid-cols-3 gap-2">@foreach (\App\Enums\PaymentMethod::cases() as $method)<x-choice name="payment_method" :value="$method->value" :label="$method->label()" :icon="$method->icon()" stacked x-model="method" required />@endforeach</div>@error('payment_method')<p class="mt-2 text-xs font-medium text-rose-deep">{{ $message }}</p>@enderror</fieldset>
                <div><x-input name="discount" label="Diskon" money optional x-model="discount" placeholder="0" /><p x-show="discountTooBig" x-cloak role="alert" class="mt-2 text-xs font-medium text-rose-deep">Diskon tidak boleh melebihi subtotal <span x-text="rupiah(subtotal)"></span>.</p></div>
                <dl class="space-y-3 border-t border-dashed border-ink/15 pt-4 text-xs"><div class="flex justify-between gap-2"><dt class="text-ink-soft">Subtotal</dt><dd class="money font-medium" x-text="rupiah(subtotal)"></dd></div><div class="flex justify-between gap-2"><dt class="text-ink-soft">Diskon</dt><dd class="money text-rose" x-text="`− ${rupiah(discountValue)}`"></dd></div><div class="flex justify-between gap-2 border-t border-ink/10 pt-4"><dt class="font-semibold">Total pembayaran</dt><dd class="money text-xl font-semibold text-plum" x-text="rupiah(total)"></dd></div></dl>
            </div>
            <div class="surface grid gap-5 p-5">
                <div><h2 class="text-sm">Informasi pelanggan</h2><p class="mt-1 text-[11px] text-ink-soft">Lengkapi jika diperlukan untuk pencatatan.</p></div>
                <x-input name="buyer_name" label="Nama pembeli atau toko" :value="$sale?->buyer_name" placeholder="Nama pelanggan" optional maxlength="255" autocomplete="off" />
                <x-input name="buyer_phone" label="Nomor WA" type="tel" :value="$sale?->buyer_phone" placeholder="08xxxxxxxxxx" optional maxlength="20" autocomplete="off" />
                <x-textarea name="note" label="Catatan" :value="$sale?->note" placeholder="Tambahkan catatan penjualan..." optional rows="2" maxlength="1000" />
            </div>
        </section>
    </div>
    <div class="sticky bottom-0 z-20 -mx-4 mt-auto flex items-center justify-between gap-3 border-t border-ink/10 bg-white/95 px-4 pb-[calc(1rem+env(safe-area-inset-bottom))] pt-4 backdrop-blur md:-mx-8 md:px-8 lg:-mx-10 lg:px-10">
        <div class="min-w-0" aria-live="polite"><p class="text-[10px] text-ink-soft" x-text="`${bottles} botol · Total penjualan`"></p><p class="money mt-1 text-xl font-semibold text-plum" x-text="rupiah(total)"></p></div>
        <x-button type="button" x-show="picking" class="lg:!hidden" x-bind:disabled="!cart.length" x-on:click="show(false)">Lanjut<x-icon name="chevron-right" size="size-4" /></x-button>
        <x-button class="shrink-0 whitespace-nowrap lg:!inline-flex" x-show="!picking" x-bind:disabled="discountTooBig || !cart.length" icon="check">{{ $submit }}</x-button>
    </div>
</form>
