<?php

namespace Database\Seeders;

use App\Models\Training;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NextWeekSeeder extends Seeder
{
    public function run(): void
    {
        $monday = today()->startOfWeek(Carbon::MONDAY);

        DB::transaction(function () use ($monday): void {
            $trainings = Training::query()
                ->where('starts_at', '>=', $monday)
                ->where('starts_at', '<', $monday->copy()->addWeek())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($trainings as $training) {
                Training::firstOrCreate([
                    'starts_at' => $training->starts_at->copy()->addWeek(),
                    'title' => $training->title,
                    'hall' => $training->hall,
                ], $training->only('trainer_name', 'duration_minutes', 'capacity', 'description'));
            }
        });
    }
}
