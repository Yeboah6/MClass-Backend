<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'assessment_attempt_id',
    'assessment_question_id',
    'answer_payload',
    'awarded_marks',
    'is_correct',
    'answered_at',
    'selected_option_ids',
    'text_response',
    'file_path',
    'grading_status',
    'grader_feedback',
    'graded_by',
    'graded_at',
])]
class AssessmentAnswer extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answer_payload' => 'array',
            'awarded_marks' => 'decimal:2',
            'is_correct' => 'boolean',
            'answered_at' => 'datetime',
            'selected_option_ids' => 'array',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AssessmentAttempt::class, 'assessment_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }

    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
