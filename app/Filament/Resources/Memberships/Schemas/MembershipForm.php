<?php

namespace App\Filament\Resources\Memberships\Schemas;

use App\Enums\MembershipType;
use App\Models\Client;
use App\Models\Membership;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class MembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Абонемент')
                    ->columns(2)
                    ->schema([
                        Select::make('client_id')
                            ->label('Клиент')
                            ->relationship('client', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn (Client $record): string => $record->fullName())
                            ->searchable(['last_name', 'first_name', 'phone'])
                            ->preload()
                            ->required(),
                        Select::make('type')
                            ->label('Тип абонемента')
                            ->options(MembershipType::class)
                            ->default(MembershipType::Monthly)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, ?MembershipType $state, ?Membership $record): void {
                                if ($state === null || $record !== null) {
                                    return;
                                }

                                $set('price', $state->defaultPrice());
                                $set('visits_total', $state->defaultVisits());
                                $set('visits_left', $state->defaultVisits());
                            }),
                        DatePicker::make('starts_at')
                            ->label('Действует с')
                            ->native(false)
                            ->default(today())
                            ->required(),
                        DatePicker::make('ends_at')
                            ->label('Действует по')
                            ->native(false)
                            ->afterOrEqual('starts_at')
                            ->required(),
                        TextInput::make('price')
                            ->label('Стоимость')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->prefix('₽')
                            ->default(MembershipType::Monthly->defaultPrice())
                            ->required(),
                        TextInput::make('visits_total')
                            ->label('Всего посещений')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(12)
                            ->required()
                            ->live(),
                        TextInput::make('visits_left')
                            ->label('Осталось посещений')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(fn (Get $get): int => (int) $get('visits_total'))
                            ->default(12)
                            ->required(),
                    ]),
            ]);
    }
}
