<?php

namespace App\Http\Resources;

use App\Models\Client;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $activeMembership = $this->activeMembership();

        return [
            'id' => $this->id,
            'full_name' => $this->fullName(),
            'last_name' => $this->last_name,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'birth_date' => $this->birth_date?->toDateString(),
            'notes' => $this->notes,
            'memberships_count' => $this->whenCounted('memberships'),
            'active_membership' => $activeMembership instanceof Membership
                ? new MembershipResource($activeMembership)
                : null,
            'memberships' => MembershipResource::collection($this->whenLoaded('memberships')),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
