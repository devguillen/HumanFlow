<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'uuid'       => Str::uuid(),
            'name'       => $this->faker->company(),
            'trade_name' => $this->faker->companySuffix(),
            'cnpj'       => $this->faker->numerify('##.###.###/0001-##'),
            'email'      => $this->faker->companyEmail(),
            'phone'      => $this->faker->phoneNumber(),
            'is_active'  => true,
        ];
    }
}
