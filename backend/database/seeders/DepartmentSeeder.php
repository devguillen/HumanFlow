<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        $departments = [
            ['name' => 'Diretoria',         'code' => 'DIR', 'cost_center' => 'CC001'],
            ['name' => 'Recursos Humanos',  'code' => 'RH',  'cost_center' => 'CC002'],
            ['name' => 'Tecnologia',        'code' => 'TI',  'cost_center' => 'CC003'],
            ['name' => 'Financeiro',        'code' => 'FIN', 'cost_center' => 'CC004'],
            ['name' => 'Comercial',         'code' => 'COM', 'cost_center' => 'CC005'],
            ['name' => 'Operações',         'code' => 'OPS', 'cost_center' => 'CC006'],
            ['name' => 'Marketing',         'code' => 'MKT', 'cost_center' => 'CC007'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(
                ['company_id' => $company->id, 'code' => $dept['code']],
                array_merge($dept, ['uuid' => Str::uuid(), 'company_id' => $company->id, 'is_active' => true])
            );
        }

        // Sub-departments
        $ti = Department::where('code', 'TI')->first();
        $subDepts = [
            ['name' => 'Backend',    'code' => 'TI-BE', 'parent_id' => $ti->id],
            ['name' => 'Frontend',   'code' => 'TI-FE', 'parent_id' => $ti->id],
            ['name' => 'DevOps',     'code' => 'TI-DO', 'parent_id' => $ti->id],
            ['name' => 'QA',         'code' => 'TI-QA', 'parent_id' => $ti->id],
        ];

        foreach ($subDepts as $sub) {
            Department::firstOrCreate(
                ['company_id' => $company->id, 'code' => $sub['code']],
                array_merge($sub, ['uuid' => Str::uuid(), 'company_id' => $company->id, 'is_active' => true])
            );
        }

        $this->command->info('Departments seeded.');
    }
}
