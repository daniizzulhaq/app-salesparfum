<x-layouts.app title="Input penjualan" :nav="false">
    <x-sale-form title="Input penjualan" :action="route('sales.store')" :back="route('sales.home')" :$catalog :$cart :$token />
</x-layouts.app>
