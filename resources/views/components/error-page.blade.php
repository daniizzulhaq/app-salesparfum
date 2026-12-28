@props(['title', 'action' => 'Ke halaman utama', 'href' => '/'])

<x-layouts.base :$title>
    <main class="mx-auto flex min-h-dvh max-w-md flex-col items-start justify-center px-6 py-12">
        <x-bottle :percent="8" :plate="false" class="h-24 w-auto" />
        <h1 class="mt-6 text-3xl">{{ $title }}</h1>
        <p class="mt-2 text-lg text-ink-soft">{{ $slot }}</p>
        <x-button :$href class="mt-6">{{ $action }}</x-button>
    </main>
</x-layouts.base>
