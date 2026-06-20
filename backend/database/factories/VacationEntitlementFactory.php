<?php

namespace Database\Factories;

use App\Models\VacationEntitlement;
use Illuminate\Database\Eloquent\Factories\Factory;

class VacationEntitlementFactory extends Factory
{
    protected $model = VacationEntitlement::class;

    public function definition(): array
    {
        return [
            'acquisition_start'   => now()->subYear()->format('Y-m-d'),
            'acquisition_end'     => now()->subDay()->format('Y-m-d'),
            'concession_deadline' => now()->addYear()->format('Y-m-d'),
            'days_entitled'       => 30,
            'days_taken'          => 0,
            'days_sold'           => 0,
            'status'              => 'available',
        ];
    }

    public function exhausted(): static
    {
        return $this->state(['days_taken' => 30, 'status' => 'exhausted']);
    }

    public function partial(): static
    {
        return $this->state(['days_taken' => 15, 'status' => 'partial']);
    }
}
