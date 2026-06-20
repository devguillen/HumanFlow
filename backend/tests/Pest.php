<?php

use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

expect()->extend('toBeValidUuid', function () {
    return $this->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i');
});

function actingAsAdmin(): \App\Models\User
{
    $company = \App\Models\Company::factory()->create();
    $user    = \App\Models\User::factory()->create(['company_id' => $company->id, 'status' => 'active']);
    $user->assignRole('admin');
    return $user;
}

function actingAsHr(): \App\Models\User
{
    $company = \App\Models\Company::firstOrCreate(
        ['cnpj' => '00.000.000/0001-00'],
        ['uuid' => \Illuminate\Support\Str::uuid(), 'name' => 'Test Co', 'is_active' => true]
    );
    $user = \App\Models\User::factory()->create(['company_id' => $company->id, 'status' => 'active']);
    $user->assignRole('hr');
    return $user;
}
