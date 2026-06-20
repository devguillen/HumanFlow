<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\WorkflowDefinition;
use Illuminate\Database\Seeder;

class WorkflowDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        $workflows = [
            [
                'name'  => 'Aprovação de Férias',
                'type'  => 'vacation',
                'steps' => [
                    ['role' => 'manager', 'label' => 'Aprovação do Gestor', 'order' => 0],
                    ['role' => 'hr',      'label' => 'Aprovação do RH',     'order' => 1],
                ],
            ],
            [
                'name'  => 'Aprovação de Promoção',
                'type'  => 'promotion',
                'steps' => [
                    ['role' => 'manager',  'label' => 'Aprovação do Gestor',   'order' => 0],
                    ['role' => 'hr',       'label' => 'Aprovação do RH',       'order' => 1],
                    ['role' => 'admin',    'label' => 'Aprovação da Diretoria', 'order' => 2],
                ],
            ],
            [
                'name'  => 'Aprovação de Desligamento',
                'type'  => 'dismissal',
                'steps' => [
                    ['role' => 'manager',  'label' => 'Aprovação do Gestor',   'order' => 0],
                    ['role' => 'hr',       'label' => 'Validação do RH',       'order' => 1],
                    ['role' => 'admin',    'label' => 'Aprovação da Diretoria', 'order' => 2],
                ],
            ],
        ];

        foreach ($workflows as $wf) {
            WorkflowDefinition::firstOrCreate(
                ['company_id' => $company->id, 'type' => $wf['type']],
                array_merge($wf, ['company_id' => $company->id, 'is_active' => true])
            );
        }

        $this->command->info('Workflow definitions seeded.');
    }
}
