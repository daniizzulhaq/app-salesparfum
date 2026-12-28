<x-layouts.app title="Profil">
    <x-page-header :title="$user->name" :subtitle="$user->role->label()" />

    <div class="grid max-w-3xl gap-8">
        <dl class="grid grid-cols-2 gap-4 border-y border-ink/15 py-4">
            <div>
                <dt class="text-sm text-ink-soft">Username</dt>
                <dd class="break-words font-semibold">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-sm text-ink-soft">Nomor WA</dt>
                <dd class="font-semibold tabular-nums">{{ $user->phone ?? 'Belum diisi' }}</dd>
            </div>
        </dl>

        <x-card>
            <h2 class="text-lg">Ganti password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 grid gap-5">
                @csrf
                @method('PUT')
                <input type="text" value="{{ $user->username }}" autocomplete="username" readonly hidden>
                <x-input name="current_password" label="Password saat ini" type="password" autocomplete="current-password" required />
                <x-input name="password" label="Password baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter." minlength="8" maxlength="72" required />
                <x-input name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
                <x-button class="md:justify-self-start">Ganti password</x-button>
            </form>
        </x-card>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="secondary" icon="log-out" class="w-full md:w-auto">Keluar</x-button>
        </form>
    </div>
</x-layouts.app>
