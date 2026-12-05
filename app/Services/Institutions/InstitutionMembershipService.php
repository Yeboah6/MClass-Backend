<?php

namespace App\Services\Institutions;

use App\Models\Institution;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstitutionMembershipService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(Institution $institution, int $perPage = 15)
    {
        return $institution->users()
            ->withPivot(['employee_number', 'membership_status', 'joined_at'])
            ->latest('institution_user.id')
            ->paginate($perPage);
    }

    public function add(User $actor, Institution $institution, array $data, Request $request): User
    {
        $user = User::findOrFail((int) $data['user_id']);

        $existing = $institution->users()->whereKey($user->getKey())->exists();
        if ($existing) {
            throw ValidationException::withMessages([
                'user_id' => ['The user is already a member of this institution.'],
            ]);
        }

        $employeeNumber = $data['employee_number'] ?? null;
        if ($employeeNumber !== null) {
            $employeeExists = DB::table('institution_user')
                ->where('institution_id', $institution->getKey())
                ->where('employee_number', $employeeNumber)
                ->exists();
            if ($employeeExists) {
                throw ValidationException::withMessages([
                    'employee_number' => ['The employee number is already used in this institution.'],
                ]);
            }
        }

        $institution->users()->attach($user->getKey(), [
            'employee_number' => $employeeNumber,
            'membership_status' => $data['membership_status'] ?? 'active',
            'joined_at' => $data['joined_at'] ?? now(),
        ]);

        $this->auditLogger->log(
            action: 'institution.member.added',
            actor: $actor,
            subject: $user,
            request: $request,
            institutionId: $institution->getKey(),
            metadata: [
                'employee_number' => $employeeNumber,
                'membership_status' => $data['membership_status'] ?? 'active',
            ],
        );

        return $user->fresh(['institutions', 'branches', 'staffProfile']);
    }

    public function update(User $actor, Institution $institution, User $user, array $data, Request $request): User
    {
        $membership = DB::table('institution_user')
            ->where('institution_id', $institution->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'user_id' => ['The user is not a member of this institution.'],
            ]);
        }

        if (array_key_exists('employee_number', $data) && $data['employee_number'] !== null) {
            $employeeExists = DB::table('institution_user')
                ->where('institution_id', $institution->getKey())
                ->where('employee_number', $data['employee_number'])
                ->where('user_id', '!=', $user->getKey())
                ->exists();
            if ($employeeExists) {
                throw ValidationException::withMessages([
                    'employee_number' => ['The employee number is already used in this institution.'],
                ]);
            }
        }

        $institution->users()->updateExistingPivot($user->getKey(), array_filter([
            'employee_number' => $data['employee_number'] ?? $membership->employee_number,
            'membership_status' => $data['membership_status'] ?? $membership->membership_status,
            'joined_at' => $data['joined_at'] ?? $membership->joined_at,
            'updated_at' => now(),
        ], fn ($value) => $value !== null));

        $this->auditLogger->log(
            action: 'institution.member.updated',
            actor: $actor,
            subject: $user,
            request: $request,
            institutionId: $institution->getKey(),
            oldValues: [
                'employee_number' => $membership->employee_number,
                'membership_status' => $membership->membership_status,
            ],
            newValues: $data,
        );

        return $user->fresh(['institutions', 'branches', 'staffProfile']);
    }

    public function remove(User $actor, Institution $institution, User $user, Request $request): void
    {
        $membership = DB::table('institution_user')
            ->where('institution_id', $institution->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'user_id' => ['The user is not a member of this institution.'],
            ]);
        }

        DB::transaction(function () use ($actor, $institution, $user, $membership, $request): void {
            $institution->users()->detach($user->getKey());

            $institutionBranchIds = $institution->branches()->pluck('branches.id');
            DB::table('branch_user')
                ->where('user_id', $user->getKey())
                ->whereIn('branch_id', $institutionBranchIds)
                ->delete();

            $this->auditLogger->log(
                action: 'institution.member.removed',
                actor: $actor,
                subject: $user,
                request: $request,
                institutionId: $institution->getKey(),
                oldValues: [
                    'employee_number' => $membership->employee_number,
                    'membership_status' => $membership->membership_status,
                ],
            );
        });
    }
}
