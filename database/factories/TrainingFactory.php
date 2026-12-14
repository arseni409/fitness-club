<?php

namespace Database\Factories;

use App\Models\Training;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Training>
 */
class TrainingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement([
                'Йога',
                'Кроссфит',
                'Пилатес',
                'Бокс',
                'Растяжка',
                'Силовая тренировка',
            ]),
            'trainer_name' => fake()->name(),
            'starts_at' => now()->addDays(fake()->numberBetween(1, 14))->setTime(10, 0),
            'duration_minutes' => 60,
            'capacity' => 12,
            'hall' => 'Зал '.fake()->numberBetween(1, 3),
            'description' => fake()->sentence(10),
        ];
    }

    public function past(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => now()->subDays(3)->setTime(18, 0),
        ]);
    }

    public function full(): static
    {
        return $this->state(fn (): array => [
            'capacity' => 1,
        ]);
    }
}
