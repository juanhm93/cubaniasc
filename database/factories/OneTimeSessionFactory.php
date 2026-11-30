<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\OneTimeSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OneTimeSession>
 */
class OneTimeSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('-1 month', '+1 month');

        return [
            'company_id' => Company::factory(),
            'place_id' => null,
            'user_id' => null,
            'type' => fake()->randomElement(['workshop', 'private_class', 'event']),
            'name' => fake()->words(3, true),
            'description' => null,
            'price' => fake()->randomFloat(2, 10, 100),
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+2 hours'),
            'capacity' => null,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
