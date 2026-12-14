<?php

namespace App\Filament\Resources\ClientTrainings\Pages;

use App\Filament\Resources\ClientTrainings\ClientTrainingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClientTrainings extends ListRecords
{
    protected static string $resource = ClientTrainingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
