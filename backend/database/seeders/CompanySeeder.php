<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::firstOrCreate(
            ['cnpj' => '00.000.000/0001-00'],
            [
                'uuid'              => Str::uuid(),
                'name'              => 'HumanFlow Demo S.A.',
                'trade_name'        => 'HumanFlow',
                'email'             => 'contato@humanflow.com.br',
                'phone'             => '(11) 4000-0000',
                'website'           => 'https://humanflow.com.br',
                'address_street'    => 'Avenida Paulista',
                'address_number'    => '1000',
                'address_city'      => 'São Paulo',
                'address_state'     => 'SP',
                'address_zip'       => '01310-100',
                'is_active'         => true,
                'settings'          => [
                    'working_days'    => ['monday','tuesday','wednesday','thursday','friday'],
                    'working_hours'   => '08:00-18:00',
                    'vacation_policy' => 'brazil_clt',
                ],
            ]
        );

        $this->command->info('Company seeded.');
    }
}
