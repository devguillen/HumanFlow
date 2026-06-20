<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        return [
            'uuid'      => Str::uuid(),
            'name'      => $this->faker->randomElement([
                'Tecnologia', 'RH', 'Financeiro', 'Marketing', 'Operações', 'Comercial',
            ]) . ' ' . $this->faker->numberBetween(1, 99),
            'code'      => strtoupper($this->faker->unique()->lexify('???')),
            'is_active' => true,
        ];
    }
}
