<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        $users = [
            [
                'name'   => 'Administrador Sistema',
                'email'  => 'admin@humanflow.com.br',
                'role'   => 'admin',
            ],
            [
                'name'   => 'Maria RH',
                'email'  => 'rh@humanflow.com.br',
                'role'   => 'hr',
            ],
            [
                'name'   => 'João Gestor',
                'email'  => 'gestor@humanflow.com.br',
                'role'   => 'manager',
            ],
            [
                'name'   => 'Carlos Colaborador',
                'email'  => 'colaborador@humanflow.com.br',
                'role'   => 'employee',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'uuid'               => Str::uuid(),
                    'company_id'         => $company->id,
                    'name'               => $userData['name'],
                    'password'           => Hash::make('Password@123'),
                    'status'             => 'active',
                    'email_verified_at'  => now(),
                ]
            );

            $user->syncRoles([$userData['role']]);
        }

        $this->command->info('Users seeded. Default password: Password@123');
    }
}
