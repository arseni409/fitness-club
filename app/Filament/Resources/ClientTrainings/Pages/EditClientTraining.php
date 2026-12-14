<?php

namespace App\Filament\Resources\ClientTrainings\Pages;

use App\Filament\Resources\ClientTrainings\ClientTrainingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClientTraining extends EditRecord
{
    protected static string $resource = ClientTrainingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
