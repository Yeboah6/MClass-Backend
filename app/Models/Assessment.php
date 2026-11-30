<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'course_id',
    'course_module_id',
    'title',
    'assessment_type',
    'time_limit_minutes',
    'attempt_limit',
    'pass_percentage',
    'randomize_questions',
    'randomize_options',
    'is_published',
    'description',
    'total_marks',
    'available_from',
    'available_until',
    'results_release_type',
    'show_correct_answers',
    'is_required',
    'created_by',
    'published_at',
])]
class Assessment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pass_percentage' => 'decimal:2',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'is_published' => 'boolean',
            'total_marks' => 'decimal:2',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'show_correct_answers' => 'boolean',
            'is_required' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(AssessmentQuestion::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
