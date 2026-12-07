<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;

it('creates the first admin from the environment settings', function () {
    config()->set('platform.admin', [
        'name' => 'مدير',
        'email' => 'Admin@Example.com',
        'phone' => '0500000000',
        'password' => 'strong-pass-123',
    ]);

    $this->seed(AdminUserSeeder::class);

    $admin = User::sole();

    expect($admin->email)->toBe('admin@example.com')
        ->and($admin->phone)->toBe('+966500000000')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue();
});

it('creates no admin without settings, so there is no default password', function () {
    config()->set('platform.admin', ['name' => null, 'email' => null, 'phone' => null, 'password' => null]);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(0);
});
