<?php

namespace Tests\Feature;

use App\Exceptions\EnrollmentDenied;
use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use App\Services\EnrollmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EnrollmentRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_with_active_membership_can_enroll(): void
    {
        $client = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create([
            'starts_at' => now()->addDays(2),
            'capacity' => 5,
        ]);

        $enrollment = app(EnrollmentService::class)->enroll($client, $training);

        $this->assertDatabaseHas('client_trainings', [
            'id' => $enrollment->id,
            'client_id' => $client->id,
            'training_id' => $training->id,
            'membership_id' => $membership->id,
        ]);
        $this->assertSame(9, $membership->fresh()->visits_left);
    }

    public function test_expired_membership_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->expired()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->assertDenied('MEMBERSHIP_EXPIRED', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_client_without_membership_is_rejected(): void
    {
        $client = Client::factory()->create();
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->assertDenied('MEMBERSHIP_REQUIRED', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_membership_without_visits_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create([
            'client_id' => $client->id,
            'visits_left' => 0,
        ]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->assertDenied('NO_VISITS_LEFT', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_future_membership_covering_training_date_is_accepted(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->create([
            'client_id' => $client->id,
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(30),
            'visits_total' => 10,
            'visits_left' => 5,
        ]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(5)]);

        $enrollment = app(EnrollmentService::class)->enroll($client, $training);

        $this->assertDatabaseHas('client_trainings', [
            'id' => $enrollment->id,
            'client_id' => $client->id,
            'training_id' => $training->id,
        ]);
    }

    public function test_membership_not_covering_training_date_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->create([
            'client_id' => $client->id,
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(40),
            'visits_total' => 10,
            'visits_left' => 5,
        ]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->assertDenied('MEMBERSHIP_EXPIRED', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_membership_of_another_client_is_rejected(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $otherClient->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $this->assertDenied(
            'MEMBERSHIP_NOT_OWNED',
            fn () => app(EnrollmentService::class)->enroll($client, $training, $membership),
        );
    }

    public function test_full_training_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create([
            'starts_at' => now()->addDays(2),
            'capacity' => 1,
        ]);

        $otherClient = Client::factory()->create();
        $otherMembership = Membership::factory()->active()->create(['client_id' => $otherClient->id]);
        ClientTraining::factory()->create([
            'client_id' => $otherClient->id,
            'training_id' => $training->id,
            'membership_id' => $otherMembership->id,
        ]);

        $this->assertDenied('TRAINING_FULL', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_duplicate_enrollment_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        app(EnrollmentService::class)->enroll($client, $training);

        $this->assertDenied('ALREADY_ENROLLED', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_past_training_is_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->past()->create();

        $this->assertDenied('TRAINING_STARTED', fn () => app(EnrollmentService::class)->enroll($client, $training));
    }

    public function test_deleting_enrollment_returns_visit_to_membership(): void
    {
        $client = Client::factory()->create();
        $membership = Membership::factory()->active()->create(['client_id' => $client->id]);
        $training = Training::factory()->create(['starts_at' => now()->addDays(2)]);

        $enrollment = app(EnrollmentService::class)->enroll($client, $training);
        $this->assertSame(9, $membership->fresh()->visits_left);

        $enrollment->delete();

        $this->assertSame(10, $membership->fresh()->visits_left);
    }

    public function test_overlapping_memberships_are_rejected(): void
    {
        $client = Client::factory()->create();
        Membership::factory()->active()->create(['client_id' => $client->id]);

        $this->expectException(ValidationException::class);

        Membership::factory()->create([
            'client_id' => $client->id,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
        ]);
    }

    private function assertDenied(string $code, callable $callback): void
    {
        try {
            $callback();
        } catch (EnrollmentDenied $exception) {
            $this->assertSame($code, $exception->errorCode);

            return;
        }

        $this->fail("Ожидалась ошибка {$code}.");
    }
}
