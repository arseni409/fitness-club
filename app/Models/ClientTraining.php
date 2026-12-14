<?php

namespace App\Models;

use Database\Factories\ClientTrainingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientTraining extends Model
{
    /** @use HasFactory<ClientTrainingFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'training_id',
        'membership_id',
        'attended',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (ClientTraining $enrollment): void {
            $membership = $enrollment->membership;

            if ($membership === null) {
                return;
            }

            if ($membership->visits_left < $membership->visits_total) {
                $membership->increment('visits_left');
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }
}
