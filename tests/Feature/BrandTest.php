<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;

it('names the platform ذكاء and shows its logo', function () {
    expect(config('app.name'))->toBe('ذكاء');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>ذكاء</title>', false)
        ->assertSee('ذكاء، الصفحة الرئيسية')
        ->assertSee('viewBox="287 331 967 287"', false)
        ->assertSee('viewBox="287 331 967 405"', false);
});

it('serves the network mark as the favicon', function () {
    expect(file_get_contents(public_path('favicon.svg')))
        ->toContain('viewBox="287 430.5 194 194"')
        ->toContain('#c2591c');
});

it('puts the logo at the top of every email', function () {
    $user = User::factory()->student()->unverified()->create();

    $html = (string) (new VerifyEmail)->toMail($user)->render();

    expect($html)
        ->toContain(asset('images/brand/zakaa-logo.png'))
        ->toContain('alt="ذكاء"');
});
