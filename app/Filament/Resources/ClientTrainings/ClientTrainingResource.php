<?php

namespace App\Filament\Resources\ClientTrainings;

use App\Filament\Resources\ClientTrainings\Pages\CreateClientTraining;
use App\Filament\Resources\ClientTrainings\Pages\EditClientTraining;
use App\Filament\Resources\ClientTrainings\Pages\ListClientTrainings;
use App\Filament\Resources\ClientTrainings\Schemas\ClientTrainingForm;
use App\Filament\Resources\ClientTrainings\Tables\ClientTrainingsTable;
use App\Models\ClientTraining;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ClientTrainingResource extends Resource
{
    protected static ?string $model = ClientTraining::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Клуб';

    protected static ?string $navigationLabel = 'Записи на тренировки';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'запись';

    protected static ?string $pluralModelLabel = 'записи';

    public static function form(Schema $schema): Schema
    {
        return ClientTrainingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClientTrainingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClientTrainings::route('/'),
            'create' => CreateClientTraining::route('/create'),
            'edit' => EditClientTraining::route('/{record}/edit'),
        ];
    }
}
