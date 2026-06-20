<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();
        $depts   = Department::where('company_id', $company->id)->pluck('id', 'code');
        $pos     = Position::where('company_id', $company->id)->pluck('id', 'title');

        $employees = [
            [
                'user_email'    => 'admin@humanflow.com.br',
                'full_name'     => 'Administrador Sistema',
                'cpf'           => '000.000.000-00',
                'hire_date'     => '2020-01-15',
                'department'    => 'DIR',
                'position'      => 'CEO',
                'salary'        => 30000,
                'registration'  => 'EMP001',
                'contract_type' => 'clt',
            ],
            [
                'user_email'    => 'rh@humanflow.com.br',
                'full_name'     => 'Maria RH',
                'cpf'           => '111.111.111-11',
                'hire_date'     => '2021-03-10',
                'department'    => 'RH',
                'position'      => 'Gerente de RH',
                'salary'        => 12000,
                'registration'  => 'EMP002',
                'contract_type' => 'clt',
            ],
            [
                'user_email'    => 'gestor@humanflow.com.br',
                'full_name'     => 'João Gestor',
                'cpf'           => '222.222.222-22',
                'hire_date'     => '2021-06-01',
                'department'    => 'TI',
                'position'      => 'Gerente de TI',
                'salary'        => 15000,
                'registration'  => 'EMP003',
                'contract_type' => 'clt',
            ],
            [
                'user_email'    => 'colaborador@humanflow.com.br',
                'full_name'     => 'Carlos Colaborador',
                'cpf'           => '333.333.333-33',
                'hire_date'     => '2022-08-15',
                'department'    => 'TI',
                'position'      => 'Desenvolvedor Pleno',
                'salary'        => 8000,
                'registration'  => 'EMP004',
                'contract_type' => 'clt',
            ],
        ];

        foreach ($employees as $data) {
            $user = User::where('email', $data['user_email'])->first();

            Employee::firstOrCreate(
                ['company_id' => $company->id, 'registration' => $data['registration']],
                [
                    'uuid'          => Str::uuid(),
                    'company_id'    => $company->id,
                    'user_id'       => $user?->id,
                    'department_id' => $depts[$data['department']] ?? null,
                    'position_id'   => $pos[$data['position']] ?? null,
                    'full_name'     => $data['full_name'],
                    'cpf'           => $data['cpf'],
                    'hire_date'     => $data['hire_date'],
                    'salary'        => $data['salary'],
                    'contract_type' => $data['contract_type'],
                    'work_regime'   => 'hybrid',
                    'status'        => 'active',
                    'corporate_email' => $data['user_email'],
                ]
            );
        }

        // Extra demo employees
        $extraEmployees = [
            ['Ana Beatriz Costa',    'EMP005', 'TI',  'Desenvolvedor Sênior',  12000, '2020-04-01'],
            ['Rafael Oliveira',      'EMP006', 'TI',  'Desenvolvedor Júnior',  4500,  '2023-02-10'],
            ['Fernanda Lima',        'EMP007', 'RH',  'Analista de RH Pleno',  5500,  '2022-01-20'],
            ['Bruno Martins',        'EMP008', 'FIN', 'Gerente Financeiro',    13000, '2019-07-15'],
            ['Juliana Santos',       'EMP009', 'FIN', 'Analista Financeiro Sênior', 8500, '2021-09-01'],
            ['Thiago Ferreira',      'EMP010', 'COM', 'Gerente Comercial',     14000, '2020-11-01'],
            ['Patricia Alves',       'EMP011', 'COM', 'Executivo de Contas',   6000,  '2022-05-16'],
            ['Lucas Rodrigues',      'EMP012', 'TI',  'Tech Lead',             14000, '2019-03-01'],
            ['Mariana Souza',        'EMP013', 'RH',  'Analista de RH Sênior', 8000,  '2020-08-01'],
            ['Eduardo Pereira',      'EMP014', 'TI',  'Desenvolvedor Pleno',   8000,  '2022-10-03'],
        ];

        foreach ($extraEmployees as [$name, $reg, $dept, $position, $salary, $hireDate]) {
            Employee::firstOrCreate(
                ['company_id' => $company->id, 'registration' => $reg],
                [
                    'uuid'          => Str::uuid(),
                    'company_id'    => $company->id,
                    'department_id' => $depts[$dept] ?? null,
                    'position_id'   => $pos[$position] ?? null,
                    'full_name'     => $name,
                    'hire_date'     => $hireDate,
                    'salary'        => $salary,
                    'contract_type' => 'clt',
                    'work_regime'   => 'hybrid',
                    'status'        => 'active',
                ]
            );
        }

        $this->command->info('Employees seeded.');
    }
}
