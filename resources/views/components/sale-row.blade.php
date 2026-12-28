@props(['sale', 'href', 'showEmployee' => false])

{{-- Satu transaksi di daftar. Relasi items (dan user jika showEmployee) harus sudah dimuat. --}}
<a href="{{ $href }}" class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1 px-4 py-3 -outline-offset-4 transition-colors hover:bg-plum-soft/40 active:bg-plum-soft md:px-6">
    <span class="min-w-0">
        <span class="line-clamp-2 font-semibold">{{ $sale->itemsSummary() }}</span>
        <span class="block text-sm text-ink-soft">
            {{ $sale->sold_at->translatedFormat('j M Y, H:i') }}
            @if ($showEmployee)
                oleh {{ $sale->user->name }}
            @elseif ($sale->buyer_name)
                untuk {{ $sale->buyer_name }}
            @endif
        </span>
    </span>
    <span class="flex flex-col items-end gap-1">
        <span class="money text-sm font-semibold">@rupiah($sale->total)</span>
        <span class="text-sm text-ink-soft">{{ $sale->payment_method->label() }}</span>
    </span>
</a>
