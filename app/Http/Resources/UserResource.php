<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone' => $user->phone,
            'status' => $user->status,
            'profile_image' => $user->avatar_path,
            'email_verified_at' => $user->email_verified_at,
            'last_login_at' => $user->last_login_at,
            'deleted_at' => $user->deleted_at,
            'institutions' => $user->relationLoaded('institutions') ? $user->institutions->map(fn ($item) => [
                'id' => $item->getKey(),
                'name' => $item->name,
                'membership_status' => $item->pivot->membership_status,
            ]) : null,
            'branches' => $user->relationLoaded('branches') ? $user->branches->map(fn ($item) => [
                'id' => $item->getKey(),
                'name' => $item->name,
                'assignment_status' => $item->pivot->assignment_status,
            ]) : null,
            'roles' => $user->relationLoaded('roles') ? $user->roles->map(fn ($item) => [
                'id' => $item->getKey(),
                'name' => $item->name,
                'slug' => $item->slug,
                'scope' => $item->scope,
                'institution_id' => $item->pivot->institution_id,
                'branch_id' => $item->pivot->branch_id,
            ]) : null,
        ];
    }
}
