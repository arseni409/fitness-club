<?php

namespace App\Filament\Resources\Trainings\Tables;

use App\Exceptions\EnrollmentDenied;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Training;
use App\Services\EnrollmentService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TrainingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('enrollments'))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('title')
                    ->label('Тренировка')
                    ->searchable(),
                TextColumn::make('trainer_name')
                    ->label('Тренер')
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->label('Начало')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('duration_minutes')
                    ->label('Минут')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('seats')
                    ->label('Места')
                    ->badge()
                    ->state(fn (Training $record): string => "{$record->seatsLeft()} из {$record->capacity}")
                    ->color(fn (Training $record): string => $record->seatsLeft() > 0 ? 'success' : 'danger'),
                TextColumn::make('hall')
                    ->label('Зал')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->state(fn (Training $record): string => match (true) {
                        $record->isPast() => 'Завершена',
                        $record->isFull() => 'Мест нет',
                        default => 'Открыта запись',
                    })
                    ->color(fn (Training $record): string => match (true) {
                        $record->isPast() => 'gray',
                        $record->isFull() => 'danger',
                        default => 'success',
                    }),
            ])
            ->filters([
                Filter::make('upcoming')
                    ->label('Только предстоящие')
                    ->query(fn (Builder $query): Builder => $query->upcoming()),
                Filter::make('full')
                    ->label('Нет свободных мест')
                    ->query(fn (Builder $query): Builder => $query->whereRaw(
                        '(SELECT COUNT(*) FROM client_trainings WHERE client_trainings.training_id = trainings.id) >= trainings.capacity'
                    )),
            ])
            ->recordActions([
                Action::make('enroll')
                    ->label('Записать клиента')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->modalHeading('Запись на тренировку')
                    ->modalSubmitActionLabel('Записать')
                    ->visible(fn (Training $record): bool => ! $record->isPast())
                    ->disabled(fn (Training $record): bool => $record->isFull())
                    ->schema([
                        Select::make('client_id')
                            ->label('Клиент')
                            ->options(fn (): array => Client::query()
                                ->orderBy('last_name')
                                ->get()
                                ->mapWithKeys(fn (Client $client): array => [$client->getKey() => $client->fullName()])
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('membership_id', null)),
                        Select::make('membership_id')
                            ->label('Абонемент')
                            ->options(function (Get $get, Training $record): array {
                                $clientId = $get('client_id');

                                if (blank($clientId)) {
                                    return [];
                                }

                                return Membership::query()
                                    ->where('client_id', $clientId)
                                    ->whereDate('starts_at', '<=', $record->starts_at->toDateString())
                                    ->whereDate('ends_at', '>=', $record->starts_at->toDateString())
                                    ->where('visits_left', '>', 0)
                                    ->get()
                                    ->mapWithKeys(fn (Membership $membership): array => [
                                        $membership->getKey() => $membership->type->getLabel()
                                            .' · до '.$membership->ends_at->format('d.m.Y')
                                            .' · осталось '.$membership->visits_left,
                                    ])
                                    ->all();
                            })
                            ->helperText('Можно не выбирать: будет использован действующий абонемент клиента. Показаны только абонементы, действующие на дату тренировки.')
                            ->nullable(),
                    ])
                    ->action(function (array $data, Training $record): void {
                        $client = Client::findOrFail($data['client_id']);
                        $membership = filled($data['membership_id'] ?? null)
                            ? Membership::findOrFail($data['membership_id'])
                            : null;

                        try {
                            app(EnrollmentService::class)->enroll($client, $record, $membership);

                            Notification::make()
                                ->title('Клиент записан на тренировку')
                                ->success()
                                ->send();
                        } catch (EnrollmentDenied $exception) {
                            Notification::make()
                                ->title('Запись невозможна')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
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
