<?php

use App\Models\User;

it('shows the Arabic login page', function () {
    $this->get('/login')->assertOk()->assertSee('تسجيل الدخول');
});

it('logs a student in with email and password', function () {
    $user = User::factory()->student()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('accepts the email in any letter case', function () {
    $user = User::factory()->create(['email' => 'sara@example.com']);

    $this->post('/login', ['email' => 'SARA@example.com', 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('refuses to log in a blocked account', function () {
    $user = User::factory()->blocked()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'هذا الحساب موقوف. تواصل مع إدارة المنصة لإعادة تفعيله.']);

    $this->assertGuest();
});

it('signs out a student whose account is blocked during their session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk();

    $user->update(['status' => 'blocked']);

    $this->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

it('throttles login after five failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertStatus(429);

    $this->assertGuest();
});

it('logs a student out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});
