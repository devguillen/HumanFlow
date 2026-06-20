<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'uuid'              => Str::uuid(),
            'company_id'        => Company::factory(),
            'name'              => $this->faker->name(),
            'email'             => $this->faker->unique()->safeEmail(),
            'password'          => Hash::make('Password@123'),
            'status'            => 'active',
            'email_verified_at' => now(),
            'locale'            => 'pt_BR',
            'timezone'          => 'America/Sao_Paulo',
        ];
    }
}
