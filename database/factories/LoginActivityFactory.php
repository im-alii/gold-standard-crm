<?php

namespace Database\Factories;

use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoginActivity>
 */
class LoginActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'device' => 'Desktop',
            'city' => 'Lahore',
            'region' => 'Punjab',
            'country' => 'Pakistan',
            'country_code' => 'PK',
            'latitude' => 31.5204,
            'longitude' => 74.3587,
            'address' => 'Gurumangat Road, Nabipura, Gulberg, Lahore Cant, Lahore Cantonment Tehsil, Lahore District, Lahore Division, Punjab, 54660, Pakistan',
            'location_source' => 'ip',
            'timezone' => 'Asia/Karachi',
            'screen_resolution' => '1920x1080',
        ];
    }
}
