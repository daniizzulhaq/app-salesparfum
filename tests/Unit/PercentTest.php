<?php

use App\Support\Percent;

it('mengubah persen ke bilangan bulat dan sebaliknya', function (string $input, int $basisPoints, string $text) {
    expect(Percent::toBasisPoints($input))->toBe($basisPoints)->and(Percent::format($basisPoints))->toBe($text);
})->with([
    ['2', 200, '2'],
    ['2,5', 250, '2,5'],
    ['1.15', 115, '1,15'],
    ['0', 0, '0'],
    ['10', 1000, '10'],
    ['100', 10_000, '100'],
]);
