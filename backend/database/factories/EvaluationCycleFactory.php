<?php

namespace Database\Factories;

use App\Models\EvaluationCycle;
use Illuminate\Database\Eloquent\Factories\Factory;

class EvaluationCycleFactory extends Factory
{
    protected $model = EvaluationCycle::class;

    public function definition(): array
    {
        $start = now()->subMonth();
        return [
            'name'        => 'Ciclo ' . $this->faker->year() . ' Q' . $this->faker->numberBetween(1, 4),
            'description' => $this->faker->sentence(),
            'type'        => $this->faker->randomElement(['360', 'manager', 'self', 'peer']),
            'start_date'  => $start->format('Y-m-d'),
            'end_date'    => $start->copy()->addMonth()->format('Y-m-d'),
            'deadline'    => $start->copy()->addMonths(2)->format('Y-m-d'),
            'status'      => 'draft',
            'competencies' => [
                ['name' => 'Comunicação', 'weight' => 25],
                ['name' => 'Liderança',   'weight' => 25],
                ['name' => 'Técnico',     'weight' => 50],
            ],
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => 'active']);
    }

    public function closed(): static
    {
        return $this->state(['status' => 'closed']);
    }
}
