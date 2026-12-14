<?php

namespace App\Models;

use Database\Factories\TrainingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Training extends Model
{
    /** @use HasFactory<TrainingFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'trainer_name',
        'starts_at',
        'duration_minutes',
        'capacity',
        'hall',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClientTraining::class);
    }

    public function clients(): BelongsToMany
    {
        return $this->belongsToMany(Client::class, 'client_trainings')
            ->withPivot(['membership_id', 'attended'])
            ->withTimestamps();
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    public function isPast(): bool
    {
        return $this->starts_at->isPast();
    }

    public function bookedCount(): int
    {
        return $this->enrollments_count ?? $this->enrollments()->count();
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->bookedCount());
    }

    public function isFull(): bool
    {
        return $this->bookedCount() >= $this->capacity;
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }
}
