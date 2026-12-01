<?php

namespace App\Http\Resources\Roles;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'slug' => $this->slug,
            'scope' => $this->scope,
            'description' => $this->description,
            'institution_id' => $this->institution_id,
            'is_system' => (bool) $this->is_system,
            'is_active' => (bool) $this->is_active,
            'permissions' => $this->relationLoaded('permissions') ? $this->permissions->map(fn ($permission) => [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'slug' => $permission->slug,
            ]) : null,
        ];
    }
}
