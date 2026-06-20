<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::first();

        $categories = [
            ['name' => 'Contratos',          'slug' => 'contratos',          'requires_expiry' => true],
            ['name' => 'Holerites',          'slug' => 'holerites',          'requires_expiry' => false],
            ['name' => 'Admissão',           'slug' => 'admissao',           'requires_expiry' => false],
            ['name' => 'Demissão',           'slug' => 'demissao',           'requires_expiry' => false],
            ['name' => 'Atestados Médicos',  'slug' => 'atestados-medicos',  'requires_expiry' => true],
            ['name' => 'Políticas Internas', 'slug' => 'politicas-internas', 'requires_expiry' => false],
            ['name' => 'Treinamentos',       'slug' => 'treinamentos',       'requires_expiry' => false],
            ['name' => 'Avaliações',         'slug' => 'avaliacoes',         'requires_expiry' => false],
            ['name' => 'Benefícios',         'slug' => 'beneficios',         'requires_expiry' => false],
            ['name' => 'Outros',             'slug' => 'outros',             'requires_expiry' => false],
        ];

        foreach ($categories as $cat) {
            DocumentCategory::firstOrCreate(
                ['company_id' => $company->id, 'slug' => $cat['slug']],
                array_merge($cat, [
                    'company_id' => $company->id,
                    'is_active'  => true,
                ])
            );
        }

        $this->command->info('Document categories seeded.');
    }
}
