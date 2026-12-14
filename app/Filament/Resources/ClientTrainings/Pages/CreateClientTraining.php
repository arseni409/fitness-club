<?php

namespace App\Filament\Resources\ClientTrainings\Pages;

use App\Exceptions\EnrollmentDenied;
use App\Filament\Resources\ClientTrainings\ClientTrainingResource;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use App\Services\EnrollmentService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateClientTraining extends CreateRecord
{
    protected static string $resource = ClientTrainingResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $client = Client::findOrFail($data['client_id']);
        $training = Training::findOrFail($data['training_id']);
        $membership = filled($data['membership_id'] ?? null)
            ? Membership::find($data['membership_id'])
            : null;

        try {
            return app(EnrollmentService::class)->enroll($client, $training, $membership);
        } catch (EnrollmentDenied $exception) {
            throw ValidationException::withMessages([
                $exception->field ?? 'client_id' => $exception->getMessage(),
            ]);
        }
    }
}
