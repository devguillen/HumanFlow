<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'uuid'         => Str::uuid(),
            'user_name'    => $this->faker->name(),
            'user_email'   => $this->faker->safeEmail(),
            'action'       => $this->faker->randomElement([
                'employee.created', 'employee.updated',
                'vacation.requested', 'vacation.approved',
                'document.uploaded', 'document.deleted',
            ]),
            'entity_type'  => $this->faker->randomElement(['Employee', 'Vacation', 'Document']),
            'entity_id'    => (string) $this->faker->numberBetween(1, 100),
            'entity_label' => $this->faker->words(2, true),
            'ip_address'   => $this->faker->ipv4(),
            'user_agent'   => 'Mozilla/5.0',
            'occurred_at'  => now(),
        ];
    }
}
