<?php

namespace Database\Factories;

use App\Models\DocumentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DocumentCategoryFactory extends Factory
{
    protected $model = DocumentCategory::class;

    public function definition(): array
    {
        $name = $this->faker->words(2, true);
        return [
            'name'           => ucwords($name),
            'slug'           => Str::slug($name),
            'description'    => $this->faker->sentence(),
            'requires_expiry' => $this->faker->boolean(),
            'is_active'      => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
