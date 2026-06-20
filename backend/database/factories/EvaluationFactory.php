<?php

namespace Database\Factories;

use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EvaluationFactory extends Factory
{
    protected $model = Evaluation::class;

    public function definition(): array
    {
        return [
            'uuid'   => Str::uuid(),
            'type'   => $this->faker->randomElement(['self', 'manager', 'peer', 'subordinate']),
            'status' => 'pending',
            'scores' => null,
        ];
    }

    public function submitted(): static
    {
        return $this->state(function () {
            $scores = [
                'comunicacao' => $this->faker->numberBetween(5, 10),
                'tecnico'     => $this->faker->numberBetween(5, 10),
                'lideranca'   => $this->faker->numberBetween(5, 10),
            ];
            $avg = array_sum($scores) / count($scores);
            return [
                'scores'       => $scores,
                'final_score'  => round($avg, 2),
                'status'       => 'submitted',
                'submitted_at' => now(),
                'strengths'    => 'Ótima comunicação.',
                'improvements' => 'Pode melhorar a liderança.',
            ];
        });
    }
}
