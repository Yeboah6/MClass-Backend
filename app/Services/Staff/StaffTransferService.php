<?php

namespace App\Services\Staff;

use App\Models\Branch;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffTransferService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function transfer(
        User $actor,
        StaffProfile $staff,
        int $destinationBranchId,
        ?string $reason,
        Request $request,
    ): StaffProfile {
        if (! $actor->isPlatformWide()
            && (! $actor->hasPermission('staff.transfer')
                && ! $actor->hasPermission('staff.manage'))) {
            throw new AuthorizationException;
        }

        $destination = Branch::findOrFail($destinationBranchId);
        if ((int) $destination->institution_id !== (int) $staff->institution_id) {
            throw ValidationException::withMessages([
                'destination_branch_id' => ['Staff transfers cannot move a user between institutions.'],
            ]);
        }

        if (! $actor->isPlatformWide()
            && (! $actor->tenantContext()->canAccessInstitution($staff->institution_id)
                || ! $actor->tenantContext()->canAccessBranch($destinationBranchId))) {
            throw new AuthorizationException;
        }

        $user = $staff->user;
        if ($user === null) {
            throw ValidationException::withMessages([
                'staff' => ['The staff profile must be linked to a user account.'],
            ]);
        }

        $institutionMembership = DB::table('institution_user')
            ->where('institution_id', $staff->institution_id)
            ->where('user_id', $user->getKey())
            ->where('membership_status', 'active')
            ->exists();
        if (! $institutionMembership) {
            throw ValidationException::withMessages([
                'staff' => ['The staff user does not have active institution membership.'],
            ]);
        }

        if ((int) $staff->branch_id === $destinationBranchId) {
            throw ValidationException::withMessages([
                'destination_branch_id' => ['The staff member is already assigned to this branch.'],
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $staff,
            $destination,
            $reason,
            $request,
            $user,
        ): StaffProfile {
            $sourceBranchId = $staff->branch_id;

            if ($sourceBranchId !== null) {
                DB::table('branch_user')
                    ->where('branch_id', $sourceBranchId)
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            DB::table('branch_user')->updateOrInsert(
                [
                    'branch_id' => $destination->getKey(),
                    'user_id' => $user->getKey(),
                ],
                [
                    'assignment_status' => 'active',
                    'assigned_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );

            $staff->branch_id = $destination->getKey();
            $staff->save();

            $this->auditLogger->log(
                action: 'staff.transferred',
                actor: $actor,
                subject: $staff,
                request: $request,
                institutionId: $staff->institution_id,
                branchId: $destination->getKey(),
                metadata: $reason ? ['reason' => $reason] : [],
                oldValues: [
                    'branch_id' => $sourceBranchId,
                ],
                newValues: [
                    'branch_id' => $destination->getKey(),
                ],
            );

            return $staff->fresh(['user', 'institution', 'branch']);
        });
    }
}
