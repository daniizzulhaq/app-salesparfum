<x-layouts.base title="Masuk" class="bg-white">
    <div class="grid min-h-dvh lg:grid-cols-[1.05fr_1fr]">
        <section class="login-art relative m-4 hidden flex-col overflow-hidden rounded-3xl p-10 lg:flex xl:p-14">
            <x-brand />
            <div class="relative z-10 my-auto py-14">
                <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-plum/15 bg-white/40 px-3 py-2 text-[10px] font-semibold tracking-wide text-plum"><span class="size-1.5 rounded-full bg-plum"></span> WORKSPACE PENJUALAN ANDA</span>
                <h1 class="max-w-lg text-[clamp(2.5rem,4.3vw,4rem)] leading-[1.15]">Titip jual tercatat.<br>Bisnis <span class="text-plum">bertumbuh.</span></h1>
                <p class="mt-5 max-w-sm text-sm leading-7 text-ink-soft">Ruang kerja sales lapangan untuk mencatat titip jual ke toko dan agen. Laporan rapi, setoran jelas, Admin mudah memeriksa.</p>
                <div class="relative mt-10 max-w-sm rounded-2xl border border-white/70 bg-white/80 p-6 shadow-float">
                    <div class="flex items-center justify-between"><span class="eyebrow">Dari catatan ke keputusan</span><span class="flex size-8 items-center justify-center rounded-lg bg-plum-soft text-plum"><x-icon name="layout-dashboard" size="size-4" /></span></div>
                    <div class="mt-5 flex h-28 items-end gap-3" aria-hidden="true">@foreach ([30, 46, 37, 62, 53, 78, 67, 95] as $height)<span class="flex-1 rounded-t-md {{ $loop->last ? 'bg-plum' : 'bg-plum/15' }}" style="height: {{ $height }}%"></span>@endforeach</div>
                    <div class="mt-4 flex items-center gap-2 border-t border-ink/5 pt-4 text-xs text-ink-soft"><x-icon name="check" size="size-4" class="text-plum" />Satu tempat untuk seluruh penjualan.</div>
                </div>
            </div>
            <p class="relative z-10 text-[11px] text-ink-soft">Dirancang untuk pekerjaan yang lebih ringan, setiap hari.</p>
            <div class="login-orbit" aria-hidden="true"></div><div class="login-orbit translate-x-20 translate-y-20" aria-hidden="true"></div>
        </section>
        <main class="flex min-h-dvh flex-col px-6 py-8 sm:px-12">
            <div class="lg:invisible"><x-brand /></div>
            <div class="mx-auto my-auto w-full max-w-[360px] py-12">
                <span class="mb-6 flex size-12 items-center justify-center rounded-2xl border border-plum/10 bg-plum-soft text-plum"><x-icon name="shopping-bag" /></span>
                <p class="eyebrow mb-3">Mulai hari yang produktif</p>
                <h2 class="text-3xl">Selamat datang kembali.</h2>
                <p class="mt-3 text-sm leading-6 text-ink-soft">Masuk sebagai sales lapangan atau Admin CASINDO.</p>
                <form method="POST" action="{{ route('login') }}" class="mt-8 grid gap-5">
                    @csrf
                    <x-input name="username" label="Username" placeholder="Masukkan username Anda" icon="user" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="50" required />
                    <x-input name="password" label="Password" placeholder="Masukkan password Anda" type="password" icon="key-round" autocomplete="current-password" required />
                    <label class="flex min-h-tap cursor-pointer items-center gap-2.5 text-xs text-ink-soft"><input type="checkbox" name="remember" value="1" checked class="form-checkbox size-4 rounded border-ink/20 text-plum focus:ring-plum">Tetap masuk di perangkat ini</label>
                    <x-button block>Masuk ke workspace <x-icon name="chevron-right" size="size-4" class="ml-auto" /></x-button>
                </form>
                <p class="mt-7 text-center text-xs leading-6 text-ink-soft">Lupa password? <span class="font-medium text-ink">Hubungi Admin</span><br>untuk mengatur ulang akun Anda.</p>
            </div>
            <p class="text-center text-[10px] text-ink-soft">© {{ now()->year }} CASINDO. Setiap penjualan berarti.</p>
        </main>
    </div>
</x-layouts.base>
