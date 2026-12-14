<?php

namespace App\Filament\Resources\ClientTrainings\Schemas;

use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ClientTrainingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Запись')
                    ->columns(2)
                    ->schema([
                        Select::make('client_id')
                            ->label('Клиент')
                            ->relationship('client', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn (Client $record): string => $record->fullName())
                            ->searchable(['last_name', 'first_name', 'phone'])
                            ->preload()
                            ->required()
                            ->live()
                            ->disabled(fn (?ClientTraining $record): bool => $record !== null),
                        Select::make('training_id')
                            ->label('Тренировка')
                            ->relationship('training', 'title')
                            ->getOptionLabelFromRecordUsing(fn (Training $record): string => $record->title.' · '.$record->starts_at->format('d.m.Y H:i'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (?ClientTraining $record): bool => $record !== null),
                        Select::make('membership_id')
                            ->label('Абонемент')
                            ->options(function (Get $get): array {
                                $clientId = $get('client_id');

                                if (blank($clientId)) {
                                    return [];
                                }

                                return Membership::query()
                                    ->where('client_id', $clientId)
                                    ->where('visits_left', '>', 0)
                                    ->orderByDesc('ends_at')
                                    ->get()
                                    ->mapWithKeys(fn (Membership $membership): array => [
                                        $membership->getKey() => $membership->type->getLabel()
                                            .' · до '.$membership->ends_at->format('d.m.Y')
                                            .' · осталось '.$membership->visits_left,
                                    ])
                                    ->all();
                            })
                            ->helperText('Если абонемент не выбран, будет использован действующий абонемент клиента.')
                            ->disabled(fn (?ClientTraining $record): bool => $record !== null),
                        Toggle::make('attended')
                            ->label('Посещение подтверждено'),
                    ]),
            ]);
    }
}
