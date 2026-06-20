<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        $depts   = Department::where('company_id', $company->id)->pluck('id', 'code');

        $positions = [
            ['title' => 'CEO',                      'level' => 'c_level',    'base_salary' => 30000, 'dept' => 'DIR'],
            ['title' => 'Gerente de RH',             'level' => 'manager',    'base_salary' => 12000, 'dept' => 'RH'],
            ['title' => 'Analista de RH Sênior',     'level' => 'senior',     'base_salary' => 8000,  'dept' => 'RH'],
            ['title' => 'Analista de RH Pleno',      'level' => 'pleno',      'base_salary' => 5500,  'dept' => 'RH'],
            ['title' => 'Analista de RH Júnior',     'level' => 'junior',     'base_salary' => 3500,  'dept' => 'RH'],
            ['title' => 'Gerente de TI',             'level' => 'manager',    'base_salary' => 15000, 'dept' => 'TI'],
            ['title' => 'Tech Lead',                 'level' => 'lead',       'base_salary' => 14000, 'dept' => 'TI'],
            ['title' => 'Desenvolvedor Sênior',      'level' => 'senior',     'base_salary' => 12000, 'dept' => 'TI'],
            ['title' => 'Desenvolvedor Pleno',       'level' => 'pleno',      'base_salary' => 8000,  'dept' => 'TI'],
            ['title' => 'Desenvolvedor Júnior',      'level' => 'junior',     'base_salary' => 4500,  'dept' => 'TI'],
            ['title' => 'Gerente Financeiro',        'level' => 'manager',    'base_salary' => 13000, 'dept' => 'FIN'],
            ['title' => 'Analista Financeiro Sênior','level' => 'senior',     'base_salary' => 8500,  'dept' => 'FIN'],
            ['title' => 'Gerente Comercial',         'level' => 'manager',    'base_salary' => 14000, 'dept' => 'COM'],
            ['title' => 'Executivo de Contas',       'level' => 'pleno',      'base_salary' => 6000,  'dept' => 'COM'],
        ];

        foreach ($positions as $pos) {
            Position::firstOrCreate(
                ['company_id' => $company->id, 'title' => $pos['title']],
                [
                    'uuid'          => Str::uuid(),
                    'company_id'    => $company->id,
                    'department_id' => $depts[$pos['dept']] ?? null,
                    'title'         => $pos['title'],
                    'level'         => $pos['level'],
                    'base_salary'   => $pos['base_salary'],
                    'salary_min'    => $pos['base_salary'] * 0.8,
                    'salary_max'    => $pos['base_salary'] * 1.3,
                    'is_active'     => true,
                ]
            );
        }

        $this->command->info('Positions seeded.');
    }
}
