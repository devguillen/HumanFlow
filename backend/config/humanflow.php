<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HumanFlow Application Configuration
    |--------------------------------------------------------------------------
    */

    'version' => env('APP_VERSION', '1.0.0'),

    'multi_tenant' => [
        'enabled'            => env('MULTI_TENANT_ENABLED', false),
        'default_company_id' => env('DEFAULT_COMPANY_ID', 1),
    ],

    'audit' => [
        'enabled'        => env('AUDIT_LOG_ENABLED', true),
        'retention_days' => env('AUDIT_LOG_RETENTION_DAYS', 365),
    ],

    'vacation' => [
        'acquisition_period_months' => 12,
        'concession_period_months'  => 12,
        'min_days_notice'           => 30,
        'max_split_periods'         => 3,
        'min_split_days'            => 14,
    ],

    'evaluation' => [
        'min_score' => 0,
        'max_score' => 10,
        'types'     => ['self', 'manager', 'peer', '360'],
    ],

    'approval_workflow' => [
        'types' => [
            'vacation'  => ['manager', 'hr'],
            'promotion' => ['manager', 'hr', 'director'],
            'document'  => ['hr'],
            'dismissal' => ['manager', 'hr', 'director'],
        ],
    ],

    'pagination' => [
        'default_per_page' => 15,
        'max_per_page'     => 100,
    ],

    'rate_limit' => [
        'api'   => env('RATE_LIMIT_API', 60),
        'login' => env('RATE_LIMIT_LOGIN', 5),
    ],

    'document' => [
        'max_size_mb' => 20,
        'allowed_types' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ],
    ],

    'roles' => [
        'admin'       => 'Administrador',
        'hr'          => 'RH',
        'manager'     => 'Gestor',
        'employee'    => 'Colaborador',
    ],

    'permissions' => [
        // Users
        'users.view'   => 'Visualizar usuários',
        'users.create' => 'Criar usuários',
        'users.update' => 'Editar usuários',
        'users.delete' => 'Excluir usuários',

        // Employees
        'employees.view'         => 'Visualizar funcionários',
        'employees.view_own'     => 'Visualizar próprio perfil',
        'employees.create'       => 'Criar funcionários',
        'employees.update'       => 'Editar funcionários',
        'employees.delete'       => 'Excluir funcionários',
        'employees.view_salary'  => 'Visualizar salários',
        'employees.manage_team'  => 'Gerenciar equipe',

        // Departments
        'departments.view'   => 'Visualizar departamentos',
        'departments.create' => 'Criar departamentos',
        'departments.update' => 'Editar departamentos',
        'departments.delete' => 'Excluir departamentos',

        // Positions
        'positions.view'   => 'Visualizar cargos',
        'positions.create' => 'Criar cargos',
        'positions.update' => 'Editar cargos',
        'positions.delete' => 'Excluir cargos',

        // Vacations
        'vacations.view'           => 'Visualizar férias',
        'vacations.view_own'       => 'Visualizar próprias férias',
        'vacations.create'         => 'Solicitar férias',
        'vacations.approve'        => 'Aprovar férias',
        'vacations.reject'         => 'Rejeitar férias',

        // Evaluations
        'evaluations.view'   => 'Visualizar avaliações',
        'evaluations.create' => 'Criar avaliações',
        'evaluations.update' => 'Editar avaliações',

        // Documents
        'documents.view'   => 'Visualizar documentos',
        'documents.upload' => 'Enviar documentos',
        'documents.delete' => 'Excluir documentos',

        // Reports
        'reports.view'       => 'Visualizar relatórios',
        'reports.export'     => 'Exportar relatórios',

        // Audit
        'audit.view' => 'Visualizar auditoria',

        // Settings
        'settings.manage' => 'Gerenciar configurações',
    ],
];
