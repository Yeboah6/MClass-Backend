<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

#[Fillable([
    'course_id',
    'institution_id',
    'branch_id',
    'assigned_to_user_id',
    'assigned_by',
    'assignment_type',
    'title',
    'instructions',
    'assigned_at',
    'starts_at',
    'due_at',
    'status',
])]
class CourseAssignment extends Model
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
            'assigned_at' => 'datetime',
            'starts_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    protected static function booted(): void
    {
        // An assignment targets exactly one of: an institution, a branch or a single user.
        static::saving(function (self $assignment): void {
            $targets = array_filter([
                $assignment->institution_id,
                $assignment->branch_id,
                $assignment->assigned_to_user_id,
            ], fn ($id) => $id !== null);

            if (count($targets) !== 1) {
                throw new InvalidArgumentException(
                    'A course assignment must target exactly one of: institution, branch or user.'
                );
            }
        });
    }
}
