<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\SaudiPhone;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * ينشئ حساب المدير الأول من متغيرات .env:
 * ADMIN_NAME و ADMIN_EMAIL و ADMIN_PHONE و ADMIN_PASSWORD.
 * لا توجد كلمة مرور افتراضية: إن لم تُضبط المتغيرات يتخطى الإنشاء.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('platform.admin');

        if (blank($config['email']) || blank($config['password'])) {
            $this->command?->warn('تخطّي إنشاء المدير: اضبط ADMIN_EMAIL و ADMIN_PASSWORD (و ADMIN_NAME و ADMIN_PHONE) في ملف .env ثم أعد php artisan db:seed --class=AdminUserSeeder');

            return;
        }

        $phone = SaudiPhone::normalize($config['phone']);

        if ($phone === null) {
            $this->command?->error('ADMIN_PHONE ليس رقم جوال سعودياً صحيحاً (مثل 0512345678).');

            return;
        }

        $user = User::firstOrNew(['email' => strtolower(trim($config['email']))]);

        if (! $user->exists) {
            $user->fill([
                'name' => $config['name'] ?: 'مدير المنصة',
                'phone' => $phone,
                'password' => $config['password'],
                'status' => UserStatus::Active,
            ]);
            $user->email_verified_at = now();
            $user->save();

            $this->command?->info("أُنشئ حساب المدير {$user->email}. سجّل الدخول من /admin وأعدّ التحقق الثنائي.");
        }

        $user->assignRole(Role::findOrCreate(User::ROLE_ADMIN, 'web'));
    }
}
