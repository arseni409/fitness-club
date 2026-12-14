<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Enums\MembershipType;
use App\Models\Membership;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MembershipsRelationManager extends RelationManager
{
    protected static string $relationship = 'memberships';

    protected static ?string $title = 'Абонементы клиента';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Тип')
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
                    ->prefix('₽')
                    ->default(MembershipType::Monthly->defaultPrice())
                    ->required(),
                TextInput::make('visits_total')
                    ->label('Всего посещений')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->live(),
                TextInput::make('visits_left')
                    ->label('Осталось')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(fn (Get $get): int => (int) $get('visits_total'))
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('type')
            ->columns([
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge(),
                TextColumn::make('starts_at')
                    ->label('С')
                    ->date('d.m.Y'),
                TextColumn::make('ends_at')
                    ->label('По')
                    ->date('d.m.Y'),
                TextColumn::make('visits')
                    ->label('Посещения')
                    ->state(fn (Membership $record): string => "{$record->visits_left} / {$record->visits_total}"),
                TextColumn::make('price')
                    ->label('Стоимость')
                    ->money('RUB', locale: 'ru'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->state(fn (Membership $record): string => $record->status())
                    ->color(fn (Membership $record): string => $record->statusColor()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Добавить абонемент'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
