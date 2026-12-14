<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\ClientTraining;
use App\Models\Membership;
use App\Models\Training;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class FitnessOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Клиентов', Client::query()->count())
                ->description('Всего в клубе')
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make('Действующих абонементов', Membership::query()->activeFor()->count())
                ->description('С остатком посещений')
                ->icon(Heroicon::OutlinedCreditCard)
                ->color('success'),
            Stat::make('Предстоящих тренировок', Training::query()->upcoming()->count())
                ->description('Открыта запись')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('info'),
            Stat::make(
                'Активных записей',
                ClientTraining::query()
                    ->whereHas('training', fn (Builder $query): Builder => $query->upcoming())
                    ->count(),
            )
                ->description('На будущие тренировки')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('warning'),
        ];
    }
}
