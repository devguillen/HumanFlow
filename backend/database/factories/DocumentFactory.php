<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'uuid'               => Str::uuid(),
            'title'              => $this->faker->sentence(3),
            'description'        => $this->faker->sentence(),
            'file_name'          => $this->faker->slug() . '.pdf',
            'file_path'          => 'documents/test/' . Str::uuid() . '.pdf',
            'disk'               => 'local',
            'mime_type'          => 'application/pdf',
            'file_size'          => $this->faker->numberBetween(1024, 1048576),
            'hash'               => Str::random(64),
            'version'            => 1,
            'requires_signature' => false,
            'is_confidential'    => false,
            'status'             => 'active',
        ];
    }

    public function confidential(): static
    {
        return $this->state(['is_confidential' => true]);
    }

    public function pendingSignature(): static
    {
        return $this->state([
            'requires_signature' => true,
            'status'             => 'pending_signature',
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'expiry_date' => now()->subDay(),
        ]);
    }
}
