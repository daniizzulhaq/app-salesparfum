@props(['sale'])

<div class="grid gap-6 lg:grid-cols-[3fr_2fr] lg:items-start">
    <x-card class="lg:order-2">
        <p class="text-ink-soft">Total</p>
        <p class="money mt-1 text-4xl font-semibold tracking-tight">@rupiah($sale->total)</p>
        <p class="mt-3 flex items-center gap-1.5 font-medium"><x-icon :name="$sale->payment_method->icon()" size="size-5" />{{ $sale->payment_method->label() }}</p>

        <dl class="mt-5 grid gap-3 border-t border-ink/10 pt-4">
            @foreach (array_filter([
                'Waktu' => $sale->sold_at->translatedFormat('j M Y, H:i'),
                'Karyawan' => $sale->user->name,
                'Pembeli' => $sale->buyer_name,
                'Nomor WA' => $sale->buyer_phone,
                'Catatan' => $sale->note,
            ]) as $term => $detail)
                <div>
                    <dt class="text-sm text-ink-soft">{{ $term }}</dt>
                    <dd class="whitespace-pre-line break-words font-medium">{{ $detail }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <section aria-labelledby="daftar-parfum">
        <h2 id="daftar-parfum" class="text-lg">Parfum</h2>
        <ul class="mt-2 divide-y divide-ink/10 border-y border-ink/15">
            @foreach ($sale->items as $item)
                <li class="flex items-center justify-between gap-4 py-3">
                    <span class="min-w-0">
                        <span class="block font-semibold">{{ $item->label() }}</span>
                        <span class="block text-sm text-ink-soft">{{ $item->qty }} botol, @rupiah($item->price) per botol</span>
                    </span>
                    <span class="money font-semibold">@rupiah($item->subtotal)</span>
                </li>
            @endforeach
        </ul>
        @if ($sale->discount > 0)
            <dl class="mt-3 grid gap-1">
                <div class="flex justify-between"><dt class="text-ink-soft">Subtotal</dt><dd class="money">@rupiah($sale->subtotal)</dd></div>
                <div class="flex justify-between"><dt class="text-ink-soft">Diskon</dt><dd class="money">@rupiah(-$sale->discount)</dd></div>
            </dl>
        @endif
        {{ $slot }}
    </section>
</div>
