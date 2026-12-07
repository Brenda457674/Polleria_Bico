<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Crea las cuentas iniciales de administrador y cocina si aún no existen.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@polleriabico.com'],
            [
                'name' => 'Administrador Bico',
                'password' => env('SEED_ADMIN_PASSWORD', 'BicoAdmin#2026!94'),
                'role' => 'admin',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'cocina@polleriabico.com'],
            [
                'name' => 'Cocina Bico',
                'password' => env('SEED_COCINA_PASSWORD', 'BicoCocina#2026!72'),
                'role' => 'cocina',
                'activo' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
