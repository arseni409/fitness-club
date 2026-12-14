<?php

namespace App\Filament\Resources\ClientTrainings\Tables;

use App\Models\ClientTraining;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientTrainingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['client', 'training', 'membership']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('client.last_name')
                    ->label('Клиент')
                    ->formatStateUsing(fn (?string $state, ClientTraining $record): string => $record->client->fullName())
                    ->searchable(['last_name', 'first_name'])
                    ->sortable(),
                TextColumn::make('training.title')
                    ->label('Тренировка')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('training.starts_at')
                    ->label('Начало')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('membership.type')
                    ->label('Абонемент')
                    ->badge()
                    ->placeholder('—'),
                IconColumn::make('attended')
                    ->label('Посетил')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Записан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('training_id')
                    ->label('Тренировка')
                    ->relationship('training', 'title')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('attended')
                    ->label('Посещение'),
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
