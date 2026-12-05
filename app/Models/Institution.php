<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
    'institution_type',
    'registration_number',
    'email',
    'phone',
    'website',
    'logo_path',
    'status',
    'settings',
    'legal_name',
    'country',
    'region',
    'city',
    'address',
    'contact_person',
    'contact_person_email',
    'contact_person_phone',
    'timezone',
    'onboarding_status',
    'activated_at',
])]
class Institution extends Model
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
            'settings' => 'array',
            'activated_at' => 'datetime',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot(['employee_number', 'membership_status', 'joined_at'])->withTimestamps();
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function courseEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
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

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }
}
