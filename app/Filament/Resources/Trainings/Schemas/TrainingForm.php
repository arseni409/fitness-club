<?php

namespace App\Filament\Resources\Trainings\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TrainingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Тренировка')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Название')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('trainer_name')
                            ->label('Тренер')
                            ->required()
                            ->maxLength(255),
                        DateTimePicker::make('starts_at')
                            ->label('Начало')
                            ->native(false)
                            ->seconds(false)
                            ->displayFormat('d.m.Y H:i')
                            ->default(now()->addDay()->setTime(10, 0))
                            ->required(),
                        TextInput::make('duration_minutes')
                            ->label('Длительность, мин')
                            ->numeric()
                            ->integer()
                            ->minValue(15)
                            ->maxValue(480)
                            ->default(60)
                            ->required(),
                        TextInput::make('capacity')
                            ->label('Мест всего')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(12)
                            ->required(),
                        TextInput::make('hall')
                            ->label('Зал')
                            ->maxLength(50),
                        Textarea::make('description')
                            ->label('Описание')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
