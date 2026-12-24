<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', Role::ADMINISTRADOR)->first();

        User::firstOrCreate(
            ['email' => 'admin@indexlibri.test'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Administrador IndexLibri',
                'password' => Hash::make('password123'),
                'active' => true,
            ]
        );
    }
}
