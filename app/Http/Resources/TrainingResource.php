<?php

namespace App\Http\Resources;

use App\Models\Training;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Training
 */
class TrainingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'trainer_name' => $this->trainer_name,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->endsAt()->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'capacity' => $this->capacity,
            'hall' => $this->hall,
            'description' => $this->description,
            'booked_count' => $this->bookedCount(),
            'seats_left' => $this->seatsLeft(),
            'is_full' => $this->isFull(),
            'is_past' => $this->isPast(),
        ];
    }
}
