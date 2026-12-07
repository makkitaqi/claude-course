<?php

use App\Support\SaudiPhone;

it('normalizes common Saudi mobile formats', function (string $input) {
    expect(SaudiPhone::normalize($input))->toBe('+966512345678');
})->with([
    '0512345678',
    '512345678',
    '+966512345678',
    '00966512345678',
    '966512345678',
    '051 234 5678',
    '051-234-5678',
    '+966 51 234 5678',
    'arabic-indic digits' => '٠٥١٢٣٤٥٦٧٨',
    'persian digits' => '۰۵۱۲۳۴۵۶۷۸',
]);

it('rejects numbers that are not Saudi mobiles', function (?string $input) {
    expect(SaudiPhone::normalize($input))->toBeNull();
})->with([
    'landline' => '0112345678',
    'too short' => '051234567',
    'too long' => '05123456789',
    'other country' => '+971512345678',
    'letters' => '05abcdefgh',
    'empty' => '',
    'null' => null,
]);

it('formats a normalized number for display', function () {
    expect(SaudiPhone::display('+966512345678'))->toBe('051 234 5678');
});
