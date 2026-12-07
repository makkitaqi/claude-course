<?php

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('sends guests to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('does not open the panel for a session from the student login page, even for an admin', function () {
    // الدخول من /login (حارس web) لا يفتح اللوحة، حتى لا يُتجاوز التحقق الثنائي
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'web')->get('/admin')->assertRedirect('/admin/login');
});

it('forbids students from the admin panel', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student, 'admin')->get('/admin')->assertForbidden();
});

it('forbids blocked admins from the admin panel', function () {
    $admin = User::factory()->admin()->blocked()->create();

    $this->actingAs($admin, 'admin')->get('/admin')->assertForbidden();
});

it('opens the panel for an admin with two-factor authentication set up', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'admin')->get('/admin')->assertOk();
});

it('forces an admin without two-factor authentication to set it up first', function () {
    $admin = User::factory()->adminWithoutMfa()->create();

    $this->actingAs($admin, 'admin')->get('/admin/courses')
        ->assertRedirect('/admin/multi-factor-authentication/set-up');
});

it('asks for the authenticator code after the admin password', function () {
    $admin = User::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    // كلمة المرور وحدها لا تكفي
    $this->assertGuest('admin');
});

it('logs the admin in with password and a valid authenticator code', function () {
    $admin = User::factory()->admin()->create();
    $code = AppAuthentication::make()->getCurrentCode($admin);

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->set('data.multiFactor.app.code', $code)
        ->call('authenticate')
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($admin, 'admin');
});

it('rejects a wrong authenticator code', function () {
    $admin = User::factory()->admin()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'password'])
        ->call('authenticate')
        ->set('data.multiFactor.app.code', '000000')
        ->call('authenticate')
        ->assertHasErrors();

    $this->assertGuest('admin');
});

it('does not let a student log in to the panel', function () {
    $student = User::factory()->student()->create();

    Livewire::test(Login::class)
        ->fillForm(['email' => $student->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest('admin');
});
