<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MembershipType: string implements HasColor, HasLabel
{
    case Single = 'single';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function getLabel(): string
    {
        return match ($this) {
            self::Single => 'Разовый',
            self::Monthly => 'Месячный',
            self::Yearly => 'Годовой',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Single => 'gray',
            self::Monthly => 'info',
            self::Yearly => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->getLabel()])
            ->all();
    }

    public function defaultPrice(): float
    {
        return match ($this) {
            self::Single => 800,
            self::Monthly => 3500,
            self::Yearly => 32000,
        };
    }

    public function defaultVisits(): int
    {
        return match ($this) {
            self::Single => 1,
            self::Monthly => 12,
            self::Yearly => 150,
        };
    }
}
