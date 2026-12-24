<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin_email');

        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = (string) config('app.admin_password');

        if (strlen($password) < 8) {
            throw new RuntimeException('Define ADMIN_PASSWORD en .env (mínimo 8 caracteres).');
        }

        $adminRole = Role::where('name', Role::ADMINISTRADOR)->first();

        User::create([
            'role_id' => $adminRole->id,
            'name' => 'Administrador IndexLibri',
            'email' => $email,
            'password' => Hash::make($password),
            'active' => true,
        ]);
    }
}
