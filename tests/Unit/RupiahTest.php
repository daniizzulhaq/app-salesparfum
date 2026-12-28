<?php

use App\Support\Rupiah;

it('memformat rupiah tanpa desimal', function (int $amount, string $expected) {
    expect(Rupiah::format($amount))->toBe(str_replace('Rp ', "Rp\u{00A0}", $expected));
})->with([
    [0, 'Rp 0'],
    [1250000, 'Rp 1.250.000'],
    [-5000, '-Rp 5.000'],
]);
