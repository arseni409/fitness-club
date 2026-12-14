<?php

namespace App\Filament\Resources\Memberships\Tables;

use App\Enums\MembershipType;
use App\Models\Membership;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MembershipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('client'))
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('client.last_name')
                    ->label('Клиент')
                    ->formatStateUsing(fn (Membership $record): string => $record->client->fullName())
                    ->searchable(['last_name', 'first_name'])
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge(),
                TextColumn::make('starts_at')
                    ->label('С')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('По')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('visits')
                    ->label('Посещения')
                    ->state(fn (Membership $record): string => "{$record->visits_left} / {$record->visits_total}"),
                TextColumn::make('price')
                    ->label('Стоимость')
                    ->money('RUB', locale: 'ru')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->state(fn (Membership $record): string => $record->status())
                    ->color(fn (Membership $record): string => $record->statusColor()),
                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(MembershipType::class),
                Filter::make('active')
                    ->label('Только действующие')
                    ->query(fn (Builder $query): Builder => $query->activeFor()),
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
