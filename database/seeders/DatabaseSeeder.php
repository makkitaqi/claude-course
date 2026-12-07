<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed
     * ينشئ الأدوار، وحساب المدير الأول من .env، ومنهج الدورة من الملحق 1.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
            CurriculumSeeder::class,
        ]);
    }
}
