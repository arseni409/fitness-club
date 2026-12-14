<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_counts_seats_and_shows_trainer_only_on_selection(): void
    {
        $this->travelTo('2026-12-15 09:00');
        $training = Training::factory()->create(['title' => 'Йога', 'starts_at' => now()->addHour(), 'capacity' => 1]);
        $client = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $client->id]);

        $this->get('/')->assertOk()->assertSee('Свободно 1 из 1')
            ->assertDontSee($training->trainer_name)->assertDontSee($client->email);
        $this->getJson(route('api.trainings.show', $training))
            ->assertJsonPath('data.trainer_name', $training->trainer_name);

        $url = route('club.enroll', $training);
        $data = ['email' => $client->email, 'phone' => preg_replace('/\D/', '', $client->phone)];
        $this->postJson($url, ['phone' => '000'] + $data)->assertUnprocessable();
        $this->postJson($url, $data)->assertOk()->assertJsonPath('data.seats_left', 0);
        $this->postJson($url, $data)->assertConflict();
        $this->assertSame(9, $membership->fresh()->visits_left);
        $this->get('/')->assertSee('Свободно 0 из 1')->assertSee('Мест нет');
    }
}
