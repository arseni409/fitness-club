<?php

namespace Database\Factories;

use App\Enums\MembershipType;
use App\Models\Client;
use App\Models\Membership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(MembershipType::cases());
        $startsAt = now()->subDays(fake()->numberBetween(1, 60))->startOfDay();
        $endsAt = $startsAt->copy()->addDays(match ($type) {
            MembershipType::Single => 1,
            MembershipType::Monthly => 30,
            MembershipType::Yearly => 365,
        });

        return [
            'client_id' => Client::factory(),
            'type' => $type,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => $type->defaultPrice(),
            'visits_total' => $type->defaultVisits(),
            'visits_left' => $type->defaultVisits(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'type' => MembershipType::Monthly,
            'starts_at' => now()->subWeek()->startOfDay(),
            'ends_at' => now()->addMonth()->startOfDay(),
            'price' => MembershipType::Monthly->defaultPrice(),
            'visits_total' => 12,
            'visits_left' => 10,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'type' => MembershipType::Monthly,
            'starts_at' => now()->subMonths(2)->startOfDay(),
            'ends_at' => now()->subDay()->startOfDay(),
            'price' => MembershipType::Monthly->defaultPrice(),
            'visits_total' => 12,
            'visits_left' => 2,
        ]);
    }
}
