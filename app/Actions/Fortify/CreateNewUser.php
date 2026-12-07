<?php

namespace App\Actions\Fortify;

use App\Enums\UserStatus;
use App\Models\User;
use App\Rules\SaudiMobile;
use App\Support\SaudiPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * تسجيل طالب جديد: الاسم والبريد والجوال (إلزامي) وكلمة المرور.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $input['email'] = Str::lower(trim((string) ($input['email'] ?? '')));
        $input['phone'] = SaudiPhone::normalize($input['phone'] ?? null) ?? ($input['phone'] ?? null);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['required', 'string', new SaudiMobile, Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ], [
            'phone.unique' => 'رقم الجوال مسجّل بحساب آخر.',
            'email.unique' => 'البريد الإلكتروني مسجّل بحساب آخر.',
        ], [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'phone' => 'رقم الجوال',
            'password' => 'كلمة المرور',
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => trim($input['name']),
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => $input['password'],
                'status' => UserStatus::Active,
            ]);

            $user->assignRole(Role::findOrCreate(User::ROLE_STUDENT, 'web'));

            return $user;
        });
    }
}
