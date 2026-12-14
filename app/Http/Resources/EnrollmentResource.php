<?php

namespace App\Http\Resources;

use App\Models\ClientTraining;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ClientTraining
 */
class EnrollmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'training_id' => $this->training_id,
            'membership_id' => $this->membership_id,
            'attended' => (bool) $this->attended,
            'client' => new ClientResource($this->whenLoaded('client')),
            'training' => new TrainingResource($this->whenLoaded('training')),
            'membership' => new MembershipResource($this->whenLoaded('membership')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
