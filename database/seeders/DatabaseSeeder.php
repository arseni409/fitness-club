<?php

namespace Database\Seeders;

use App\Enums\MembershipType;
use App\Exceptions\EnrollmentDenied;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@fitness-club.test'],
            [
                'name' => 'Администратор',
                'password' => Hash::make('password'),
            ],
        );

        $clients = collect([
            ['Иванов', 'Пётр', 'Сергеевич', '+7 (900) 111-22-33', 'ivanov@example.com', '1990-05-14'],
            ['Смирнова', 'Анна', 'Игоревна', '+7 (900) 222-33-44', 'smirnova@example.com', '1995-11-02'],
            ['Кузнецов', 'Максим', null, '+7 (900) 333-44-55', 'kuznetsov@example.com', '1988-03-21'],
            ['Попова', 'Елена', 'Андреевна', '+7 (900) 444-55-66', 'popova@example.com', '2001-07-30'],
            ['Соколов', 'Дмитрий', 'Олегович', '+7 (900) 555-66-77', 'sokolov@example.com', '1993-01-17'],
            ['Лебедева', 'Ольга', null, '+7 (900) 666-77-88', 'lebedeva@example.com', '1999-09-09'],
            ['Новиков', 'Артём', 'Викторович', '+7 (900) 777-88-99', 'novikov@example.com', '1985-12-05'],
            ['Морозова', 'Мария', 'Павловна', '+7 (900) 888-99-00', 'morozova@example.com', '2003-04-23'],
        ])->map(fn (array $row): Client => Client::create([
            'last_name' => $row[0],
            'first_name' => $row[1],
            'middle_name' => $row[2],
            'phone' => $row[3],
            'email' => $row[4],
            'birth_date' => $row[5],
        ]));

        $this->membership($clients[0], MembershipType::Monthly, -10, 20, 10);
        $this->membership($clients[1], MembershipType::Yearly, -30, 335, 120);
        $this->membership($clients[2], MembershipType::Monthly, -60, -10, 0);
        $this->membership($clients[3], MembershipType::Single, 0, 3, 1);
        $this->membership($clients[4], MembershipType::Monthly, 10, 40, 12);
        $this->membership($clients[5], MembershipType::Monthly, -5, 25, 0, 8);
        $this->membership($clients[7], MembershipType::Monthly, -20, 2, 5);

        $trainings = collect([
            $this->training('Йога', 'Ирина Волкова', 1, 10, 0, 10),
            $this->training('Кроссфит', 'Алексей Громов', 1, 18, 0, 8),
            $this->training('Бокс', 'Сергей Ковалёв', 2, 19, 0, 6),
            $this->training('Пилатес', 'Ирина Волкова', 3, 10, 0, 12),
            $this->training('Растяжка', 'Марина Белова', 4, 18, 0, 10),
            $this->training('Силовая тренировка', 'Алексей Громов', 2, 8, 0, 2),
        ]);

        $enrollments = [
            [$clients[0], $trainings[0]],
            [$clients[1], $trainings[0]],
            [$clients[3], $trainings[1]],
            [$clients[7], $trainings[1]],
            [$clients[1], $trainings[2]],
            [$clients[0], $trainings[3]],
            [$clients[0], $trainings[5]],
            [$clients[1], $trainings[5]],
        ];

        $service = app(EnrollmentService::class);

        foreach ($enrollments as [$client, $training]) {
            try {
                $service->enroll($client, $training);
            } catch (EnrollmentDenied) {
                // Демонстрационные данные не должны останавливать сидирование.
            }
        }

        $this->call(NextWeekSeeder::class);
    }

    private function membership(
        Client $client,
        MembershipType $type,
        int $startsInDays,
        int $endsInDays,
        int $visitsLeft,
        ?int $visitsTotal = null,
    ): Membership {
        return Membership::create([
            'client_id' => $client->getKey(),
            'type' => $type,
            'starts_at' => today()->addDays($startsInDays),
            'ends_at' => today()->addDays($endsInDays),
            'price' => $type->defaultPrice(),
            'visits_total' => $visitsTotal ?? $type->defaultVisits(),
            'visits_left' => $visitsLeft,
        ]);
    }

    private function training(
        string $title,
        string $trainer,
        int $daysFromNow,
        int $hour,
        int $minutes,
        int $capacity,
    ): Training {
        return Training::create([
            'title' => $title,
            'trainer_name' => $trainer,
            'starts_at' => today()->addDays($daysFromNow)->setTime($hour, $minutes),
            'duration_minutes' => 60,
            'capacity' => $capacity,
            'hall' => 'Зал 1',
            'description' => "Групповая тренировка «{$title}».",
        ]);
    }
}
