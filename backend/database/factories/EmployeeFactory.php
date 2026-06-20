<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'uuid'          => Str::uuid(),
            'company_id'    => Company::factory(),
            'full_name'     => $this->faker->name(),
            'registration'  => $this->faker->unique()->numerify('######'),
            'birth_date'    => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'gender'        => $this->faker->randomElement(['male', 'female', 'not_informed']),
            'corporate_email' => $this->faker->unique()->safeEmail(),
            'personal_email'  => $this->faker->safeEmail(),
            'phone'           => $this->faker->phoneNumber(),
            'mobile'          => $this->faker->phoneNumber(),
            'hire_date'       => $this->faker->dateTimeBetween('-5 years', 'now')->format('Y-m-d'),
            'contract_type'   => $this->faker->randomElement(['clt', 'pj', 'intern']),
            'work_regime'     => $this->faker->randomElement(['on_site', 'remote', 'hybrid']),
            'salary'          => $this->faker->numberBetween(3000, 20000),
            'salary_type'     => 'monthly',
            'status'          => 'active',
            'address_street'  => $this->faker->streetName(),
            'address_number'  => $this->faker->buildingNumber(),
            'address_city'    => $this->faker->city(),
            'address_state'   => $this->faker->stateAbbr(),
            'address_zip'     => $this->faker->postcode(),
        ];
    }

    public function terminated(): static
    {
        return $this->state([
            'status'           => 'terminated',
            'termination_date' => $this->faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
        ]);
    }

    public function onVacation(): static
    {
        return $this->state(['status' => 'on_vacation']);
    }
}
