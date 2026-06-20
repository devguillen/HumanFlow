<?php

namespace Database\Factories;

use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PositionFactory extends Factory
{
    protected $model = Position::class;

    public function definition(): array
    {
        $level = $this->faker->randomElement(['junior', 'pleno', 'senior', 'lead', 'manager']);
        $base  = match($level) {
            'junior'  => $this->faker->numberBetween(3000, 5000),
            'pleno'   => $this->faker->numberBetween(5000, 9000),
            'senior'  => $this->faker->numberBetween(9000, 15000),
            'lead'    => $this->faker->numberBetween(12000, 18000),
            'manager' => $this->faker->numberBetween(10000, 25000),
            default   => 5000,
        };

        return [
            'uuid'        => Str::uuid(),
            'title'       => $this->faker->jobTitle(),
            'code'        => strtoupper($this->faker->unique()->lexify('????')),
            'level'       => $level,
            'base_salary' => $base,
            'salary_min'  => $base * 0.8,
            'salary_max'  => $base * 1.3,
            'is_active'   => true,
        ];
    }
}
