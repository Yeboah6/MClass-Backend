<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'institution_id',
    'branch_id',
    'employee_number',
    'department',
    'job_title',
    'employment_type',
    'employment_status',
    'date_of_employment',
    'date_of_birth',
    'gender',
    'phone',
    'address',
    'profile_photo_path',
    'additional_information',
])]
class StaffProfile extends Model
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
            'date_of_employment' => 'date',
            'date_of_birth' => 'date',
            'additional_information' => 'array',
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
}
