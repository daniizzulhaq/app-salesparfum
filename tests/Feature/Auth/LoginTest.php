<?php

use App\Models\User;

it('mengarahkan tiap role ke halamannya setelah login', function (string $role, string $path) {
    $user = User::factory()->create(['role' => $role]);

    $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect($path);
    $this->assertAuthenticatedAs($user);
    $this->get('/login')->assertRedirect($path);
})->with([
    ['super_admin', '/admin/dashboard'],
    ['karyawan', '/sales'],
]);

it('menerima username dengan huruf besar dan spasi', function () {
    User::factory()->create(['username' => 'rina']);

    $this->post('/login', ['username' => ' Rina ', 'password' => 'password'])->assertRedirect('/sales');
});

it('menolak password salah', function () {
    $user = User::factory()->create();

    $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
        ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
    $this->assertGuest();
});

it('menolak user nonaktif', function () {
    $user = User::factory()->inactive()->create();

    $this->post('/login', ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors(['username' => __('auth.inactive')]);
    $this->assertGuest();
});

it('mengeluarkan user yang dinonaktifkan saat sesinya masih aktif', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/sales')->assertOk();

    $user->update(['is_active' => false]);

    $this->get('/sales')->assertRedirect('/login');
    $this->assertGuest();
});

it('membatasi percobaan login', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['username' => $user->username, 'password' => 'salah']);
    }

    $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertSessionHasErrors('username');
    $this->assertGuest();
});

it('bisa logout', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});
