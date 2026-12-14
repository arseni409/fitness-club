<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientTraining>
 */
class ClientTrainingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'training_id' => Training::factory(),
            'membership_id' => Membership::factory(),
            'attended' => false,
        ];
    }
}
