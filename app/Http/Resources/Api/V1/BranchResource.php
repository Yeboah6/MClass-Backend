<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Branch $branch */
        $branch = $this->resource;

        return [
            'id' => $branch->getKey(),
            'institution_id' => $branch->institution_id,
            'institution' => $branch->relationLoaded('institution') && $branch->institution ? [
                'id' => $branch->institution->getKey(),
                'name' => $branch->institution->name,
                'code' => $branch->institution->slug,
            ] : null,
            'name' => $branch->name,
            'code' => $branch->code,
            'email' => $branch->email,
            'phone' => $branch->phone,
            'address' => $branch->address,
            'status' => $branch->status,
            'staff_capacity' => $branch->staff_capacity,
            'branch_type' => $branch->branch_type,
            'region' => $branch->region,
            'city' => $branch->city,
            'postal_address' => $branch->postal_address,
            'manager_user_id' => $branch->manager_user_id,
            'opened_at' => $branch->opened_at,
            'created_at' => $branch->created_at,
            'updated_at' => $branch->updated_at,
            'statistics' => [
                'staff' => (int) ($branch->staff_profiles_count ?? $branch->staffProfiles()->count()),
                'members' => (int) ($branch->users_count ?? $branch->users()->count()),
            ],
        ];
    }
}
