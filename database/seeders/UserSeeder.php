<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Tres usuarios de prueba (contraseña: password). */
    public function run(): void
    {
        $usuarios = [
            ['name' => 'Administrador', 'email' => 'admin@ejemplo.cl', 'is_admin' => true],
            ['name' => 'Camila Rojas', 'email' => 'camila@ejemplo.cl', 'is_admin' => false],
            ['name' => 'Diego Muñoz', 'email' => 'diego@ejemplo.cl', 'is_admin' => false],
        ];

        foreach ($usuarios as $u) {
            User::updateOrCreate(['email' => $u['email']], $u + ['password' => 'password']);
        }
    }
}
