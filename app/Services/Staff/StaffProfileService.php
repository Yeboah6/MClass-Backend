<?php

namespace App\Services\Staff;

use App\Models\Branch;
use App\Models\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffProfileService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(User $actor, array $filters = [], int $perPage = 15)
    {
        $query = StaffProfile::query()->with(['user', 'institution', 'branch']);

        if (! $actor->isPlatformWide()) {
            $institutionIds = $actor->institutions()
                ->wherePivot('membership_status', 'active')
                ->pluck('institutions.id');
            $roleInstitutionIds = $actor->roles()
                ->whereNotNull('user_role.institution_id')
                ->pluck('user_role.institution_id');
            $branchIds = $actor->branches()->pluck('branches.id');

            $query->where(function ($query) use ($institutionIds, $roleInstitutionIds, $branchIds): void {
                $query->whereIn('staff_profiles.institution_id', $institutionIds->merge($roleInstitutionIds)->unique())
                    ->orWhereIn('staff_profiles.branch_id', $branchIds);
            });
        }

        if (! empty($filters['institution_id'])) {
            $institutionId = (int) $filters['institution_id'];
            if (! $actor->isPlatformWide() &&
                ! $actor->tenantContext()->canAccessInstitution($institutionId)) {
                throw new AuthorizationException;
            }
            $query->where('staff_profiles.institution_id', $institutionId);
        }
        if (! empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            if (! $actor->isPlatformWide() &&
                ! $actor->tenantContext()->canAccessBranch($branchId)) {
                throw new AuthorizationException;
            }
            $query->where('staff_profiles.branch_id', $branchId);
        }
        if (! empty($filters['department'])) {
            $query->where('staff_profiles.department', (string) $filters['department']);
        }
        if (! empty($filters['job_title'])) {
            $query->where('staff_profiles.job_title', 'like', '%'.(string) $filters['job_title'].'%');
        }
        if (! empty($filters['employment_type'])) {
            $query->where('staff_profiles.employment_type', (string) $filters['employment_type']);
        }
        if (! empty($filters['employment_status'])) {
            $query->where('staff_profiles.employment_status', (string) $filters['employment_status']);
        }
        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($query) use ($search): void {
                $query->where('staff_profiles.employee_number', 'like', "%{$search}%")
                    ->orWhere('staff_profiles.department', 'like', "%{$search}%")
                    ->orWhere('staff_profiles.job_title', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $sort = (string) ($filters['sort'] ?? 'latest');
        if ($sort === 'name') {
            $query->join('users', 'users.id', '=', 'staff_profiles.user_id')
                ->orderBy('users.name');
        } elseif ($sort === 'employee_number') {
            $query->orderBy('staff_profiles.employee_number');
        } else {
            $query->latest('staff_profiles.id');
        }

        return $query->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): StaffProfile
    {
        $institutionId = (int) $data['institution_id'];
        $institution = Institution::findOrFail($institutionId);

        if (! $actor->isPlatformWide() &&
            (! $actor->tenantContext()->canAccessInstitution($institutionId)
                || ! $actor->hasPermission('staff.create'))) {
            throw new AuthorizationException;
        }

        $target = User::findOrFail((int) $data['user_id']);
        $institutionMembership = DB::table('institution_user')
            ->where('institution_id', $institutionId)
            ->where('user_id', $target->getKey())
            ->where('membership_status', 'active')
            ->exists();
        if (! $institutionMembership) {
            throw ValidationException::withMessages([
                'user_id' => ['The user must have active membership in the selected institution.'],
            ]);
        }
        if ($target->staffProfile()->exists()) {
            throw ValidationException::withMessages([
                'user_id' => ['The user already has a staff profile.'],
            ]);
        }

        if (isset($data['branch_id'])) {
            $branch = Branch::findOrFail((int) $data['branch_id']);
            if ((int) $branch->institution_id !== $institutionId) {
                throw ValidationException::withMessages([
                    'branch_id' => ['The branch must belong to the selected institution.'],
                ]);
            }
            if (! $actor->isPlatformWide() &&
                ! $actor->tenantContext()->canAccessBranch($branch->getKey())) {
                throw new AuthorizationException;
            }
        }

        if (! empty($data['employee_number'])) {
            $employeeExists = StaffProfile::where('institution_id', $institutionId)
                ->where('employee_number', $data['employee_number'])
                ->exists();
            if ($employeeExists) {
                throw ValidationException::withMessages([
                    'employee_number' => ['The employee number is already used in this institution.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $target, $data, $request): StaffProfile {
            $staff = StaffProfile::create($data);

            $this->auditLogger->log(
                action: 'staff.created',
                actor: $actor,
                subject: $staff,
                request: $request,
                institutionId: $staff->institution_id,
                branchId: $staff->branch_id,
                newValues: $staff->only([
                    'user_id', 'institution_id', 'branch_id', 'employee_number',
                    'department', 'job_title', 'employment_type', 'employment_status',
                ]),
            );

            return $staff->load(['user', 'institution', 'branch']);
        });
    }

    public function update(User $actor, StaffProfile $staff, array $data, Request $request): StaffProfile
    {
        if (array_key_exists('branch_id', $data) && $data['branch_id'] !== null) {
            $branch = Branch::findOrFail((int) $data['branch_id']);
            if ((int) $branch->institution_id !== (int) $staff->institution_id) {
                throw ValidationException::withMessages([
                    'branch_id' => ['The branch must belong to the staff profile institution.'],
                ]);
            }
        }

        if (! empty($data['employee_number'])) {
            $employeeExists = StaffProfile::where('institution_id', $staff->institution_id)
                ->where('employee_number', $data['employee_number'])
                ->whereKeyNot($staff->getKey())
                ->exists();
            if ($employeeExists) {
                throw ValidationException::withMessages([
                    'employee_number' => ['The employee number is already used in this institution.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $staff, $data, $request): StaffProfile {
            $oldValues = $staff->only([
                'branch_id', 'employee_number', 'department', 'job_title',
                'employment_type', 'employment_status',
            ]);
            $staff->update($data);

            $this->auditLogger->log(
                action: 'staff.updated',
                actor: $actor,
                subject: $staff,
                request: $request,
                institutionId: $staff->institution_id,
                branchId: $staff->branch_id,
                oldValues: $oldValues,
                newValues: $staff->only([
                    'branch_id', 'employee_number', 'department', 'job_title',
                    'employment_type', 'employment_status',
                ]),
            );

            return $staff->fresh(['user', 'institution', 'branch']);
        });
    }

    public function updateStatus(User $actor, StaffProfile $staff, string $status, Request $request): StaffProfile
    {
        $oldStatus = $staff->employment_status;
        $staff->employment_status = $status;
        $staff->save();

        $this->auditLogger->log(
            action: 'staff.status.updated',
            actor: $actor,
            subject: $staff,
            request: $request,
            institutionId: $staff->institution_id,
            branchId: $staff->branch_id,
            oldValues: ['employment_status' => $oldStatus],
            newValues: ['employment_status' => $status],
        );

        return $staff->fresh(['user', 'institution', 'branch']);
    }
}
