<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => 'R-'.fake()->unique()->numerify('###'),
            'number' => fake()->unique()->numerify('###'),
            'type' => fake()->randomElement(['JEDNOOSOBOWY', 'DWUOSOBOWY']),
            'capacity' => 2,
            'amenities' => ['WIFI', 'TV'],
            'price_per_night' => fake()->randomFloat(2, 150, 500),
            'currency' => 'PLN',
            'is_active' => true,
        ];
    }
}
