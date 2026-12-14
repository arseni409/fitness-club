<?php

namespace App\Http\Resources;

use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Membership
 */
class MembershipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'type' => [
                'value' => $this->type->value,
                'label' => $this->type->getLabel(),
            ],
            'starts_at' => $this->starts_at->toDateString(),
            'ends_at' => $this->ends_at->toDateString(),
            'price' => (float) $this->price,
            'visits_total' => $this->visits_total,
            'visits_left' => $this->visits_left,
            'is_active' => $this->isActive(),
            'is_expired' => $this->isExpired(),
            'status' => $this->status(),
        ];
    }
}
