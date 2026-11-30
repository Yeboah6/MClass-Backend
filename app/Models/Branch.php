<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'institution_id',
    'name',
    'code',
    'email',
    'phone',
    'address',
    'status',
    'staff_capacity',
    'branch_type',
    'region',
    'city',
    'postal_address',
    'manager_user_id',
    'opened_at',
])]
class Branch extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opened_at' => 'date',
        ];
    }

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

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function staffProfiles(): HasMany
    {
        return $this->hasMany(StaffProfile::class);
    }

    public function courseAssignments(): HasMany
    {
        return $this->hasMany(CourseAssignment::class);
    }

    public function learningLinks(): HasMany
    {
        return $this->hasMany(BranchLearningLink::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(StaffAccessLog::class);
    }
}
