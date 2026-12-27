<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\ReservationPartnerService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReservationPartnerService>
 */
class ReservationPartnerServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'partner_code' => fake()->randomElement(['A', 'B']),
            'service_name' => fake()->randomElement(['MASAŻ', 'TRENING']),
            'status' => 'AKTYWNA',
        ];
    }
}
