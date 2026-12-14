<?php

namespace App\Models;

use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = [
        'last_name',
        'first_name',
        'middle_name',
        'phone',
        'email',
        'birth_date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClientTraining::class);
    }

    public function trainings(): BelongsToMany
    {
        return $this->belongsToMany(Training::class, 'client_trainings')
            ->withPivot(['membership_id', 'attended'])
            ->withTimestamps();
    }

    public function fullName(): string
    {
        return collect([$this->last_name, $this->first_name, $this->middle_name])
            ->filter()
            ->implode(' ');
    }

    /**
     * Действующий абонемент клиента на указанную дату.
     */
    public function activeMembership(?Carbon $date = null): ?Membership
    {
        $date ??= today();

        if ($this->relationLoaded('memberships')) {
            return $this->memberships
                ->filter(fn (Membership $membership): bool => $membership->isActive($date))
                ->sortByDesc(fn (Membership $membership) => $membership->ends_at)
                ->first();
        }

        return $this->memberships()
            ->whereDate('starts_at', '<=', $date->toDateString())
            ->whereDate('ends_at', '>=', $date->toDateString())
            ->where('visits_left', '>', 0)
            ->orderByDesc('ends_at')
            ->first();
    }

    public function hasActiveMembership(?Carbon $date = null): bool
    {
        return $this->activeMembership($date) !== null;
    }
}
