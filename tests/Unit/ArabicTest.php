<?php

use App\Support\Arabic;

it('agrees the counted noun with the number', function (int $n, string $expected) {
    expect(Arabic::lessons($n))->toBe($expected);
})->with([
    [1, 'درس واحد'],
    [2, 'درسان'],
    [3, '3 دروس'],
    [10, '10 دروس'],
    [11, '11 درساً'],
    [40, '40 درساً'],
    [100, '100 درس'],
    [103, '103 دروس'],
]);
