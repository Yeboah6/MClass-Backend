<?php

namespace App\Services\Branches;

use App\Models\Branch;
use App\Models\Institution;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BranchService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(User $actor, array $filters = [], int $perPage = 15)
    {
        $query = Branch::query()
            ->with('institution')
            ->withCount(['staffProfiles', 'users']);

        if (! $actor->isPlatformWide()) {
            $institutionIds = $actor->institutions()
                ->wherePivot('membership_status', 'active')
                ->pluck('institutions.id');
            $roleInstitutionIds = $actor->roles()
                ->whereNotNull('user_role.institution_id')
                ->pluck('user_role.institution_id');
            $branchIds = $actor->branches()->pluck('branches.id');

            $query->where(function ($query) use ($institutionIds, $roleInstitutionIds, $branchIds): void {
                $allowedInstitutions = $institutionIds->merge($roleInstitutionIds)->unique();
                $query->whereIn('branches.institution_id', $allowedInstitutions)
                    ->orWhereIn('branches.id', $branchIds);
            });
        }

        if (! empty($filters['institution_id'])) {
            $institutionId = (int) $filters['institution_id'];
            if (! $actor->isPlatformWide() &&
                ! $actor->tenantContext()->canAccessInstitution($institutionId)) {
                throw new AuthorizationException;
            }
            $query->where('branches.institution_id', $institutionId);
        }
        if (! empty($filters['status'])) {
            $query->where('branches.status', (string) $filters['status']);
        }
        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(fn ($query) => $query
                ->where('branches.name', 'like', "%{$search}%")
                ->orWhere('branches.code', 'like', "%{$search}%")
                ->orWhere('branches.email', 'like', "%{$search}%"));
        }

        return $query->latest('branches.id')->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): Branch
    {
        $institutionId = (int) $data['institution_id'];
        $institution = Institution::findOrFail($institutionId);

        if (! $actor->isPlatformWide() &&
            ! $actor->tenantContext()->canAccessInstitution($institutionId)) {
            throw new AuthorizationException;
        }

        if (array_key_exists('manager_user_id', $data)) {
            $managerId = (int) $data['manager_user_id'];
            $manager = User::find($managerId);
            $managerBelongs = $manager !== null && (
                $manager->isPlatformWide()
                || $manager->institutions()->whereKey($institutionId)->exists()
                || $manager->roles()->wherePivot('institution_id', $institutionId)->exists()
            );
            if (! $managerBelongs) {
                throw ValidationException::withMessages([
                    'manager_user_id' => ['The manager must belong to the selected institution.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $institution, $data, $request): Branch {
            $branch = Branch::create([
                ...$data,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->auditLogger->log(
                action: 'branch.created',
                actor: $actor,
                subject: $branch,
                request: $request,
                institutionId: $institution->getKey(),
                branchId: $branch->getKey(),
                newValues: $branch->only(['name', 'code', 'institution_id', 'status']),
            );

            return $branch->load(['institution'])->loadCount(['staffProfiles', 'users']);
        });
    }

    public function update(User $actor, Branch $branch, array $data, Request $request): Branch
    {
        if (isset($data['manager_user_id'])) {
            $managerId = (int) $data['manager_user_id'];
            $manager = $data['manager_user_id'] === null ? null : User::find($managerId);
            $managerBelongs = $manager === null || $manager->isPlatformWide()
                || $manager->institutions()->whereKey($branch->institution_id)->exists()
                || $manager->roles()->wherePivot('institution_id', $branch->institution_id)->exists();
            if (! $managerBelongs) {
                throw ValidationException::withMessages([
                    'manager_user_id' => ['The manager must belong to the selected institution.'],
                ]);
            }
        }

        return DB::transaction(function () use ($actor, $branch, $data, $request): Branch {
            $oldValues = $branch->only(['name', 'code', 'status', 'manager_user_id']);
            $branch->update($data);

            $this->auditLogger->log(
                action: 'branch.updated',
                actor: $actor,
                subject: $branch,
                request: $request,
                institutionId: $branch->institution_id,
                branchId: $branch->getKey(),
                oldValues: $oldValues,
                newValues: $branch->only(['name', 'code', 'status', 'manager_user_id']),
            );

            return $branch->fresh(['institution'])->loadCount(['staffProfiles', 'users']);
        });
    }

    public function updateStatus(User $actor, Branch $branch, string $status, Request $request): Branch
    {
        $oldStatus = $branch->status;
        $branch->status = $status;
        $branch->save();

        $this->auditLogger->log(
            action: match ($status) {
                'active' => 'branch.activated',
                'suspended' => 'branch.suspended',
                default => 'branch.deactivated',
            },
            actor: $actor,
            subject: $branch,
            request: $request,
            institutionId: $branch->institution_id,
            branchId: $branch->getKey(),
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $status],
        );

        return $branch->fresh(['institution'])->loadCount(['staffProfiles', 'users']);
    }
}
