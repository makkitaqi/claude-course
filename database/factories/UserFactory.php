<?php

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+9665'.fake()->unique()->numerify('########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => UserStatus::Active,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Blocked,
        ]);
    }

    public function student(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(Role::findOrCreate(User::ROLE_STUDENT, 'web'));
        });
    }

    /**
     * مدير أعدّ التحقق الثنائي مسبقاً (مطلوب لدخول لوحة الإدارة).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'app_authentication_secret' => app(AppAuthentication::class)->generateSecret(),
        ])->afterCreating(function (User $user): void {
            $user->assignRole(Role::findOrCreate(User::ROLE_ADMIN, 'web'));
        });
    }

    /**
     * مدير لم يُعدّ التحقق الثنائي بعد.
     */
    public function adminWithoutMfa(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(Role::findOrCreate(User::ROLE_ADMIN, 'web'));
        });
    }
}
