<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Личные данные')
                    ->columns(3)
                    ->schema([
                        TextInput::make('last_name')
                            ->label('Фамилия')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('first_name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('middle_name')
                            ->label('Отчество')
                            ->maxLength(255),
                        DatePicker::make('birth_date')
                            ->label('Дата рождения')
                            ->native(false)
                            ->maxDate(today()),
                    ]),
                Section::make('Контакты')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('Телефон')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label('Электронная почта')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Textarea::make('notes')
                            ->label('Заметки')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
