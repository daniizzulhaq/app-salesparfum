<?php

use Illuminate\Support\Facades\Route;

/** Semua halaman GET dengan awalan tertentu yang tidak butuh parameter. */
function pagePaths(string $prefix): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), $prefix) && in_array('GET', $route->methods(), true) && ! str_ends_with($route->getName() ?? '', '.lookup'))
        ->map(fn ($route) => '/'.$route->uri())
        ->reject(fn (string $path) => str_contains($path, '{'))
        ->values()
        ->all();
}

it('membuka semua halaman admin hanya untuk super admin', function () {
    $owner = owner();
    $seller = karyawan();
    sale($seller);
    $paths = pagePaths('admin');
    expect(count($paths))->toBeGreaterThan(10);

    foreach ($paths as $path) {
        $this->actingAs($owner)->get($path)->assertOk();
        $this->actingAs($seller)->get($path)->assertForbidden();
    }
});

it('membuka semua halaman sales hanya untuk karyawan', function () {
    $owner = owner();
    $seller = karyawan();
    sale($seller);
    $paths = pagePaths('sales');
    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path) {
        $this->actingAs($seller)->get($path)->assertOk();
        $this->actingAs($owner)->get($path)->assertForbidden();
    }
});

it('mengarahkan tamu ke login', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/sales', '/admin/dashboard', '/profil']);
