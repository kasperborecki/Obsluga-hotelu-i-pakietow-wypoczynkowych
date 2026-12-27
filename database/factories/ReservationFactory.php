<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => 'RES-'.Str::ulid(),
            'room_id' => Room::factory(),
            'user_id' => User::factory(),
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2,
            'status' => 'AKTYWNA',
            'guest_first_name' => fake()->firstName(),
            'guest_last_name' => fake()->lastName(),
            'guest_email' => fake()->safeEmail(),
            'guest_phone' => '+48000000000',
            'total_price' => 640.00,
            'currency' => 'PLN',
        ];
    }
}
