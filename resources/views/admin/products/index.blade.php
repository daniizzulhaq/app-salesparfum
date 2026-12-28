<x-layouts.app title="Jenis parfum">
    <x-page-header title="Jenis parfum & harga" subtitle="Tiga jenis parfum untuk titip jual sales lapangan. Pencatatan tidak memakai nama aroma." />
    <div class="grid gap-4 lg:grid-cols-3">
        @foreach ($products as $product)
            <a href="{{ route('admin.products.edit', $product) }}" class="surface block p-5 transition-colors hover:border-plum/30">
                <div class="flex items-center justify-between"><span class="metric-icon"><x-icon name="spray-can" size="size-5" /></span><x-badge>{{ $product->field_code ?? 'Produk' }}</x-badge></div>
                <h2 class="mt-5 text-lg">{{ $product->name }}</h2>
                @foreach ($product->variants as $variant)<p class="mt-2 text-xs text-ink-soft">{{ $variant->size_ml }} ML</p><dl class="mt-5 grid grid-cols-2 gap-3 border-t border-ink/10 pt-4"><div><dt class="text-[10px] text-ink-soft">Harga toko / agen</dt><dd class="money mt-2 font-semibold">@rupiah($variant->price)</dd></div><div><dt class="text-[10px] text-ink-soft">Harga cash</dt><dd class="money mt-2 font-semibold">@rupiah($variant->cash_price ?? $variant->price)</dd></div></dl>@endforeach
                <span class="mt-6 flex items-center gap-1 text-xs font-semibold text-plum">Atur harga<x-icon name="chevron-right" size="size-4" /></span>
            </a>
        @endforeach
    </div>
</x-layouts.app>
