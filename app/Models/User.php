<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Support\Tenancy\TenantContext;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'phone',
    'password',
    'status',
    'last_login_at',
    'username',
    'avatar_path',
    'preferred_language',
    'timezone',
    'last_seen_at',
    'account_locked_until',
    'must_change_password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements CanResetPasswordContract, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use CanResetPassword, HasFactory, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
            'account_locked_until' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class)->withPivot(['employee_number', 'membership_status', 'joined_at'])->withTimestamps();
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->withPivot(['assignment_status', 'assigned_at'])->withTimestamps();
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role')->withPivot(['id', 'institution_id', 'branch_id', 'assigned_by'])->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function createdInvitations(): HasMany
    {
        return $this->hasMany(BranchInvitation::class, 'created_by');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    public function courseAssignmentsReceived(): HasMany
    {
        return $this->hasMany(CourseAssignment::class, 'assigned_to_user_id');
    }

    public function courseAssignmentsCreated(): HasMany
    {
        return $this->hasMany(CourseAssignment::class, 'assigned_by');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(StaffAccessLog::class);
    }

    public function learningLinksCreated(): HasMany
    {
        return $this->hasMany(BranchLearningLink::class, 'created_by');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function assessmentAttempts(): HasManyThrough
    {
        return $this->hasManyThrough(AssessmentAttempt::class, CourseEnrollment::class);
    }

    public function tenantContext(): TenantContext
    {
        return TenantContext::for($this);
    }

    public function hasPermission(string $permission): bool
    {
        return $this->tenantContext()->hasPermission($permission);
    }

    public function isPlatformWide(): bool
    {
        return $this->tenantContext()->isPlatformWide();
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
