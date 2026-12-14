<?php

namespace App\Services;

use App\Exceptions\EnrollmentDenied;
use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    /**
     * Записать клиента на тренировку.
     *
     * @throws EnrollmentDenied
     */
    public function enroll(Client $client, Training $training, ?Membership $membership = null): ClientTraining
    {
        return DB::transaction(function () use ($client, $training, $membership): ClientTraining {
            // Админка и сайт могут одновременно занять последнее место.
            $training = Training::lockForUpdate()->findOrFail($training->getKey());
            $membership = $membership
                ? Membership::lockForUpdate()->findOrFail($membership->getKey())
                : $this->membershipFor($client, $training);

            $this->assertCanEnroll($client, $training, $membership);

            // Посещение резервируется в момент записи.
            $membership->decrement('visits_left');

            return ClientTraining::create([
                'client_id' => $client->getKey(),
                'training_id' => $training->getKey(),
                'membership_id' => $membership->getKey(),
                'attended' => false,
            ]);
        });
    }

    private function membershipFor(Client $client, Training $training): Membership
    {
        $membership = $client->memberships()
            ->activeFor($training->starts_at)
            ->orderByDesc('ends_at')
            ->lockForUpdate()
            ->first();

        if ($membership === null) {
            $latestMembership = $client->memberships()->orderByDesc('ends_at')->first();

            if ($latestMembership === null) {
                throw EnrollmentDenied::membershipRequired();
            }

            if ($latestMembership->isExpired()) {
                throw EnrollmentDenied::membershipExpired('срок истёк '.$latestMembership->ends_at->format('d.m.Y'));
            }

            if ($latestMembership->visits_left < 1) {
                throw EnrollmentDenied::noVisitsLeft();
            }

            throw EnrollmentDenied::membershipExpired(
                'период '.$latestMembership->starts_at->format('d.m.Y').' – '.$latestMembership->ends_at->format('d.m.Y'),
            );
        }

        return $membership;
    }

    /**
     * Проверить все правила записи, ничего не изменяя.
     *
     * @throws EnrollmentDenied
     */
    public function assertCanEnroll(Client $client, Training $training, Membership $membership): void
    {
        if ($membership->client_id !== $client->getKey()) {
            throw EnrollmentDenied::membershipNotOwned();
        }

        if ($training->isPast()) {
            throw EnrollmentDenied::trainingStarted();
        }

        if (! $membership->coversDate($training->starts_at)) {
            throw EnrollmentDenied::membershipExpired(
                'период '.$membership->starts_at->format('d.m.Y').' – '.$membership->ends_at->format('d.m.Y'),
            );
        }

        if ($membership->visits_left < 1) {
            throw EnrollmentDenied::noVisitsLeft();
        }

        if ($training->isFull()) {
            throw EnrollmentDenied::trainingFull();
        }

        $alreadyEnrolled = $training->enrollments()
            ->where('client_id', $client->getKey())
            ->exists();

        if ($alreadyEnrolled) {
            throw EnrollmentDenied::alreadyEnrolled();
        }
    }
}
