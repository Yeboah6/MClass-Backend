<?php

namespace App\Services\Branches;

use App\Models\Branch;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BranchMembershipService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(Branch $branch, int $perPage = 15)
    {
        return $branch->users()
            ->withPivot(['assignment_status', 'assigned_at'])
            ->latest('branch_user.id')
            ->paginate($perPage);
    }

    public function add(User $actor, Branch $branch, array $data, Request $request): User
    {
        $user = User::findOrFail((int) $data['user_id']);

        $institutionMembership = DB::table('institution_user')
            ->where('institution_id', $branch->institution_id)
            ->where('user_id', $user->getKey())
            ->where('membership_status', 'active')
            ->exists();

        if (! $institutionMembership) {
            throw ValidationException::withMessages([
                'user_id' => ['The user must have an active membership in the branch institution.'],
            ]);
        }

        if ($branch->users()->whereKey($user->getKey())->exists()) {
            throw ValidationException::withMessages([
                'user_id' => ['The user is already assigned to this branch.'],
            ]);
        }

        $branch->users()->attach($user->getKey(), [
            'assignment_status' => $data['assignment_status'] ?? 'active',
            'assigned_at' => $data['assigned_at'] ?? now(),
        ]);

        $this->auditLogger->log(
            action: 'branch.member.assigned',
            actor: $actor,
            subject: $user,
            request: $request,
            institutionId: $branch->institution_id,
            branchId: $branch->getKey(),
            metadata: [
                'assignment_status' => $data['assignment_status'] ?? 'active',
            ],
        );

        return $user->fresh(['institutions', 'branches', 'staffProfile']);
    }

    public function remove(User $actor, Branch $branch, User $user, Request $request): void
    {
        $membership = DB::table('branch_user')
            ->where('branch_id', $branch->getKey())
            ->where('user_id', $user->getKey())
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'user_id' => ['The user is not assigned to this branch.'],
            ]);
        }

        $branch->users()->detach($user->getKey());

        $staffProfile = $user->staffProfile;
        if ($staffProfile !== null && (int) $staffProfile->branch_id === $branch->getKey()) {
            $staffProfile->branch_id = null;
            $staffProfile->save();
        }

        $this->auditLogger->log(
            action: 'branch.member.removed',
            actor: $actor,
            subject: $user,
            request: $request,
            institutionId: $branch->institution_id,
            branchId: $branch->getKey(),
            oldValues: [
                'assignment_status' => $membership->assignment_status,
                'assigned_at' => $membership->assigned_at,
            ],
        );
    }
}
