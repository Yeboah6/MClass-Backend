<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['institution_id', 'name', 'code', 'email', 'phone', 'address', 'status', 'staff_capacity'])]
class Branch extends Model
{
    use SoftDeletes;

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['assignment_status', 'assigned_at'])->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(BranchInvitation::class);
    }
}
