<?php

namespace Database\Factories;

use App\Models\PartnerOperation;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PartnerOperation>
 */
class PartnerOperationFactory extends Factory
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
            'operation' => 'CANCEL_SERVICE',
            'idempotency_key' => Str::uuid()->toString(),
            'status' => 'PENDING',
            'attempts' => 0,
        ];
    }
}
