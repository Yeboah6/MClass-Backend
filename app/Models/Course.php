<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'institution_id',
    'category_id',
    'created_by',
    'title',
    'slug',
    'code',
    'description',
    'thumbnail_path',
    'estimated_duration_minutes',
    'completion_threshold',
    'requires_pre_test',
    'requires_final_test',
    'issues_certificate',
    'status',
    'published_at',
    'difficulty_level',
    'passing_percentage',
    'validity_period_days',
    'archived_at',
])]
class Course extends Model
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
            'completion_threshold' => 'decimal:2',
            'requires_pre_test' => 'boolean',
            'requires_final_test' => 'boolean',
            'issues_certificate' => 'boolean',
            'published_at' => 'datetime',
            'passing_percentage' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CourseAssignment::class);
    }
}
