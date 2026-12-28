<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('menampilkan profil untuk kedua role', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get('/profil')->assertOk()->assertSee($user->username);
})->with(['super_admin', 'karyawan']);

it('mengganti password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/profil/password', [
        'current_password' => 'password',
        'password' => 'rahasia-baru',
        'password_confirmation' => 'rahasia-baru',
    ])->assertRedirect('/profil')->assertSessionHas('toast', 'Password diganti');

    expect(Hash::check('rahasia-baru', $user->fresh()->password))->toBeTrue();
});

it('menolak ganti password jika password lama salah', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/profil/password', [
        'current_password' => 'salah',
        'password' => 'rahasia-baru',
        'password_confirmation' => 'rahasia-baru',
    ])->assertSessionHasErrors(['current_password' => 'Password saat ini salah.']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
