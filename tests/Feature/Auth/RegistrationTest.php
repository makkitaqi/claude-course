<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

function registrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'سارة أحمد',
        'email' => 'Sara@Example.com',
        'phone' => '0512345678',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ], $overrides);
}

it('shows the Arabic registration page', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('رقم الجوال');
});

it('registers a student with a normalized Saudi phone and sends a verification email', function () {
    Notification::fake();

    $this->post('/register', registrationData())->assertRedirect('/dashboard');

    $user = User::sole();

    expect($user->email)->toBe('sara@example.com')
        ->and($user->phone)->toBe('+966512345678')
        ->and($user->hasRole(User::ROLE_STUDENT))->toBeTrue()
        ->and($user->isAdmin())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse();

    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('accepts a phone typed in Arabic-Indic digits', function () {
    $this->post('/register', registrationData(['phone' => '٠٥١٢٣٤٥٦٧٨']))->assertRedirect('/dashboard');

    expect(User::sole()->phone)->toBe('+966512345678');
});

it('requires a phone number', function () {
    $this->post('/register', registrationData(['phone' => '']))->assertSessionHasErrors('phone');

    expect(User::count())->toBe(0);
});

it('rejects a phone that is not a Saudi mobile', function () {
    $this->post('/register', registrationData(['phone' => '+971512345678']))
        ->assertSessionHasErrors(['phone' => 'أدخل رقم جوال سعودي صحيحاً يبدأ بـ 05، مثل 0512345678.']);
});

it('rejects a phone already used by another account, whatever its format', function () {
    User::factory()->create(['phone' => '+966512345678']);

    $this->post('/register', registrationData(['email' => 'other@example.com', 'phone' => '00966512345678']))
        ->assertSessionHasErrors(['phone' => 'رقم الجوال مسجّل بحساب آخر.']);
});

it('rejects a duplicate email regardless of letter case', function () {
    User::factory()->create(['email' => 'sara@example.com']);

    $this->post('/register', registrationData(['phone' => '0599999999']))->assertSessionHasErrors('email');
});

it('requires a password with letters and numbers', function () {
    $this->post('/register', registrationData(['password' => 'onlyletters', 'password_confirmation' => 'onlyletters']))
        ->assertSessionHasErrors('password');
});
