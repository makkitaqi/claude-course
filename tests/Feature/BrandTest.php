<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;

it('names the platform ذكاء and shows its logo', function () {
    expect(config('app.name'))->toBe('ذكاء');

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>ذكاء</title>', false)
        ->assertSee('ذكاء، الصفحة الرئيسية')
        ->assertSee('viewBox="0 0 1286.11 400.2"', false)
        ->assertSee('group-hover:rotate-[120deg]', false);
});

it('serves the neural mark on an orange tile as the browser and phone icon', function () {
    expect(file_get_contents(public_path('favicon.svg')))
        ->toContain('viewBox="0 0 100 100"')
        ->toContain('fill="#c2591c"');

    expect(file_exists(public_path('apple-touch-icon.png')))->toBeTrue();

    $this->get('/')->assertSee('apple-touch-icon.png', false);
});

it('puts the logo at the top of every email', function () {
    $user = User::factory()->student()->unverified()->create();

    $html = (string) (new VerifyEmail)->toMail($user)->render();

    expect($html)
        ->toContain(asset('images/brand/zakaa-logo.png'))
        ->toContain('alt="ذكاء"');
});
