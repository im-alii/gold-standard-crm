<?php

namespace Database\Factories;

use App\Models\AllowedIp;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllowedIp>
 */
class AllowedIpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ip_address' => fake()->unique()->ipv4(),
            'label' => fake()->words(2, true),
            'is_active' => true,
        ];
    }
}
