<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'institution_id',
    'branch_id',
    'branch_learning_link_id',
    'branch_invitation_id',
    'event',
    'status',
    'ip_address',
    'user_agent',
    'metadata',
    'accessed_at',
])]
#[WithoutTimestamps]
class StaffAccessLog extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'accessed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function learningLink(): BelongsTo
    {
        return $this->belongsTo(BranchLearningLink::class, 'branch_learning_link_id');
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(BranchInvitation::class, 'branch_invitation_id');
    }
}
