<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebsiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id'       => Client::factory(),
            'url'             => $this->faker->url(),
            'is_up'           => true,
            'last_checked_at' => null,
            'last_error'      => null,
        ];
    }

    public function down(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_up'      => false,
            'last_error' => 'Connection timed out',
        ]);
    }
}
