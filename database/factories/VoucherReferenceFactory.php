<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Voucher;
use App\Models\VoucherReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoucherReference>
 */
class VoucherReferenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'voucher_id' => Voucher::factory(),
            'reservation_id' => Reservation::factory(),
            'status' => 'ZAREZERWOWANY',
        ];
    }
}
