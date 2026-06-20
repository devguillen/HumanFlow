<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vacation;
use App\Models\VacationEntitlement;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class VacationFactory extends Factory
{
    protected $model = Vacation::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('+30 days', '+90 days');
        $end   = (clone $start)->modify('+21 days');

        $company     = Company::factory()->create(['is_active' => true]);
        $employee    = Employee::factory()->create(['company_id' => $company->id]);
        $entitlement = VacationEntitlement::factory()->create(['employee_id' => $employee->id]);
        $requester   = User::factory()->create(['company_id' => $company->id]);

        return [
            'uuid'           => Str::uuid(),
            'employee_id'    => $employee->id,
            'entitlement_id' => $entitlement->id,
            'requested_by'   => $requester->id,
            'start_date'     => $start->format('Y-m-d'),
            'end_date'       => $end->format('Y-m-d'),
            'working_days'   => 14,
            'days_sold'      => 0,
            'status'         => 'pending',
            'is_split'       => false,
            'split_part'     => 1,
        ];
    }
}
