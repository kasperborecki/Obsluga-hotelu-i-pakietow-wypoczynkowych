<?php

namespace Database\Factories;

use App\Models\ServiceAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<ServiceAccount>
 */
class ServiceAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Str::uuid()->toString(),
            'name' => fake()->company(),
            'kind' => 'D',
            'client_secret_hash' => Hash::make(Str::random(48)),
            'scopes' => ['reservations:create', 'reservations:read', 'reservations:cancel'],
            'is_active' => true,
        ];
    }
}
