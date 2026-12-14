<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_trainings_endpoint_returns_upcoming_trainings(): void
    {
        Training::factory()->create(['starts_at' => now()->addDays(2), 'capacity' => 10]);
        Training::factory()->past()->create();

        $this->getJson('/api/trainings?upcoming=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.seats_left', 10);
    }

    public function test_client_can_be_enrolled_through_api(): void
    {
        $client = Client::factory()->create(['last_name' => 'Иванов']);
        Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2), 'capacity' => 5]);

        $response = $this->postJson("/api/trainings/{$training->id}/enrollments", [
            'client_id' => $client->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.client_id', $client->id)
            ->assertJsonPath('data.training_id', $training->id)
            ->assertHeader('Location');

        $this->assertDatabaseHas('client_trainings', [
            'client_id' => $client->id,
            'training_id' => $training->id,
        ]);
    }

    public function test_expired_membership_returns_conflict(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->expired()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->postJson("/api/trainings/{$training->id}/enrollments", [
            'client_id' => $client->id,
        ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'MEMBERSHIP_EXPIRED');
    }

    public function test_unknown_client_returns_validation_error(): void
    {
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->postJson("/api/trainings/{$training->id}/enrollments", [
            'client_id' => 999999,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('client_id');
    }

    public function test_enrollment_can_be_cancelled_and_visit_is_returned(): void
    {
        $client = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2), 'capacity' => 5]);

        $enrollmentId = $this->postJson("/api/trainings/{$training->id}/enrollments", [
            'client_id' => $client->id,
        ])->assertCreated()->json('data.id');

        $this->deleteJson("/api/enrollments/{$enrollmentId}")->assertNoContent();

        $this->assertDatabaseMissing('client_trainings', ['id' => $enrollmentId]);
        $this->assertSame(10, $membership->fresh()->visits_left);
    }

    public function test_client_profile_contains_memberships_and_enrollments(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create(['client_id' => $client->id]);

        $this->getJson("/api/clients/{$client->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $client->id)
            ->assertJsonCount(1, 'data.memberships')
            ->assertJsonPath('data.active_membership.is_active', true);
    }
}
