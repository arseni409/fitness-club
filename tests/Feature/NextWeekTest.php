<?php

namespace Tests\Feature;

use App\Models\ClientTraining;
use App\Models\Training;
use Database\Seeders\NextWeekSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NextWeekTest extends TestCase
{
    use RefreshDatabase;

    public function test_week_is_copied_once_without_copying_bookings(): void
    {
        $this->travelTo('2026-12-15 09:00');
        $training = Training::factory()->create(['starts_at' => '2026-12-20 18:00', 'capacity' => 1]);
        ClientTraining::factory()->create(['training_id' => $training->id]);

        $this->seed(NextWeekSeeder::class);
        $copy = Training::where('starts_at', '2026-12-27 18:00:00')->sole();
        $this->assertSame(1, $copy->seatsLeft());
        $this->assertSame(0, $training->seatsLeft());

        ClientTraining::factory()->create(['training_id' => $copy->id]);
        $this->seed(NextWeekSeeder::class);
        $this->assertDatabaseCount('trainings', 2);
        $this->assertSame(0, $copy->seatsLeft());
    }
}
