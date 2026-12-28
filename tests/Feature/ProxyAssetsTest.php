<?php

it('menghasilkan URL HTTPS ketika ngrok meneruskan request melalui loopback', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders(['Host' => 'wangi-demo.ngrok-free.app', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
        ->get('http://wangi-demo.ngrok-free.app/login')
        ->assertOk()
        ->assertSee('action="https://wangi-demo.ngrok-free.app/login"', false);
});

it('tetap menggunakan HTTP untuk akses lokal langsung', function () {
    $this->get('http://localhost/login')
        ->assertOk()
        ->assertSee('action="http://localhost/login"', false);
});

it('menautkan hasil build CSS dan JavaScript relatif terhadap domain pengunjung', function () {
    if (! is_file(public_path('build/manifest.json'))) {
        $this->markTestSkipped('Jalankan npm run build untuk memeriksa aset hasil build.');
    }

    $this->withVite();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders(['Host' => 'wangi-demo.ngrok-free.app', 'X-Forwarded-Proto' => 'https'])
        ->get('http://wangi-demo.ngrok-free.app/login')->assertOk();

    expect($response->getContent())
        ->toMatch('/href="\/build\/assets\/app-[^"]+\.css"/')
        ->toMatch('/src="\/build\/assets\/app-[^"]+\.js"/')
        ->not->toContain('http://localhost/build/', 'http://wangi-demo.ngrok-free.app/build/');
});
