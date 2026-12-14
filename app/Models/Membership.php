<?php

namespace App\Models;

use App\Enums\MembershipType;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'type',
        'starts_at',
        'ends_at',
        'price',
        'visits_total',
        'visits_left',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MembershipType::class,
            'starts_at' => 'date',
            'ends_at' => 'date',
            'price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Membership $membership): void {
            if ($membership->ends_at->lt($membership->starts_at)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'Дата окончания не может быть раньше даты начала.',
                ]);
            }

            if ($membership->visits_left > $membership->visits_total) {
                throw ValidationException::withMessages([
                    'visits_left' => 'Остаток посещений не может превышать общее количество.',
                ]);
            }

            $overlap = static::query()
                ->where('client_id', $membership->client_id)
                ->when($membership->exists, fn (Builder $query): Builder => $query->whereKeyNot($membership->getKey()))
                ->whereDate('starts_at', '<=', $membership->ends_at->toDateString())
                ->whereDate('ends_at', '>=', $membership->starts_at->toDateString())
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'starts_at' => 'У клиента уже есть абонемент на пересекающиеся даты.',
                ]);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClientTraining::class);
    }

    public function trainings(): BelongsToMany
    {
        return $this->belongsToMany(Training::class, 'client_trainings')
            ->withPivot(['attended'])
            ->withTimestamps();
    }

    public function scopeActiveFor(Builder $query, ?Carbon $date = null): Builder
    {
        $date ??= today();

        return $query
            ->whereDate('starts_at', '<=', $date->toDateString())
            ->whereDate('ends_at', '>=', $date->toDateString())
            ->where('visits_left', '>', 0);
    }

    /**
     * Покрывает ли абонемент указанную дату тренировки.
     */
    public function coversDate(Carbon $date): bool
    {
        $day = $date->toDateString();

        return $this->starts_at->toDateString() <= $day
            && $this->ends_at->toDateString() >= $day;
    }

    public function isActive(?Carbon $date = null): bool
    {
        $date ??= today();

        return $this->coversDate($date) && $this->visits_left > 0;
    }

    public function isExpired(): bool
    {
        return $this->ends_at->lt(today());
    }

    public function isUpcoming(): bool
    {
        return $this->starts_at->gt(today());
    }

    public function status(): string
    {
        return match (true) {
            $this->isUpcoming() => 'Ожидает начала',
            $this->isExpired() => 'Истёк',
            $this->visits_left < 1 => 'Посещения закончились',
            default => 'Действует',
        };
    }

    public function statusColor(): string
    {
        return match (true) {
            $this->isUpcoming() => 'warning',
            $this->isExpired(), $this->visits_left < 1 => 'danger',
            default => 'success',
        };
    }
}
