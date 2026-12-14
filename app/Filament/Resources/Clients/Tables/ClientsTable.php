<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\Client;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('memberships')->withCount(['memberships', 'enrollments']))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Клиент')
                    ->state(fn (Client $record): string => $record->fullName())
                    ->searchable(['last_name', 'first_name', 'middle_name'])
                    ->sortable(['last_name']),
                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Электронная почта')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('birth_date')
                    ->label('Дата рождения')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('membership')
                    ->label('Абонемент')
                    ->badge()
                    ->state(fn (Client $record): string => $record->activeMembership()?->type->getLabel() ?? 'Нет')
                    ->color(fn (Client $record): string => $record->hasActiveMembership() ? 'success' : 'danger'),
                TextColumn::make('memberships_count')
                    ->label('Всего абонементов')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('enrollments_count')
                    ->label('Записей')
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('membership')
                    ->label('Абонемент')
                    ->options([
                        'active' => 'Действующий',
                        'none' => 'Нет действующего',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'active' => $query->whereHas('memberships', fn (Builder $q): Builder => $q->activeFor()),
                            'none' => $query->whereDoesntHave('memberships', fn (Builder $q): Builder => $q->activeFor()),
                            default => $query,
                        };
                    }),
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
