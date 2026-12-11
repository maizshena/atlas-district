<?php

namespace Database\Factories;

use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Venue>
 */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'capacity' => fake()->numberBetween(500, 50000),
            'image_url' => null,
            'location' => fake()->streetAddress().', '.fake()->city(),
            'rental_price_per_day' => fake()->numberBetween(5, 200) * 1000000,
        ];
    }
}
