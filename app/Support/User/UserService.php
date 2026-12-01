<?php

namespace App\Support\User;

use App\Models\Branch;
use App\Models\Institution;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(User $actor, array $filters = [], int $perPage = 15)
    {
        $query = User::query()->with(['institutions', 'branches', 'roles', 'staffProfile']);

        if (! $actor->isPlatformWide()) {
            $institutionIds = $actor->institutions()->pluck('institutions.id');
            $branchIds = $actor->branches()->pluck('branches.id');
            $query->where(function ($query) use ($institutionIds, $branchIds): void {
                $query->whereHas('institutions', fn ($relation) => $relation->whereIn('institutions.id', $institutionIds))
                    ->orWhereHas('branches', fn ($relation) => $relation->whereIn('branches.id', $branchIds));
            });
        }

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%"));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['institution_id'])) {
            $query->whereHas('institutions', fn ($relation) => $relation->whereKey((int) $filters['institution_id']));
        }
        if (! empty($filters['branch_id'])) {
            $query->whereHas('branches', fn ($relation) => $relation->whereKey((int) $filters['branch_id']));
        }
        if (! empty($filters['role_id'])) {
            $query->whereHas('roles', fn ($relation) => $relation->whereKey((int) $filters['role_id']));
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): User
    {
        return DB::transaction(function () use ($actor, $data, $request): User {
            $institutionIds = collect($data['institution_ids'] ?? [])
                ->filter(fn (int $id) => $actor->isPlatformWide() || $actor->tenantContext()->canAccessInstitution($id))
                ->values();
            $branchIds = collect($data['branch_ids'] ?? [])
                ->filter(fn (int $id) => $actor->isPlatformWide() || $actor->tenantContext()->canAccessBranch($id))
                ->values();

            $password = isset($data['password'])
                ? (string) $data['password']
                : Str::random(32);

            $user = User::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'username' => $data['username'] ?? null,
                'password' => Hash::make($password),
                'status' => 'active',
                'must_change_password' => ! isset($data['password']),
            ]);

            $user->institutions()->syncWithoutDetaching($institutionIds->all());
            $user->branches()->syncWithoutDetaching($branchIds->all());

            foreach ($institutionIds as $institutionId) {
                $institution = Institution::find($institutionId);
                if ($institution === null) {
                    continue;
                }
                $branchId = $branchIds->first(fn (int $id) => (int) Branch::find($id)?->institution_id === $institutionId);
                $user->staffProfile()->updateOrCreate(
                    ['institution_id' => $institutionId],
                    ['branch_id' => $branchId],
                );
            }

            $this->auditLogger->log(
                action: 'auth.user.created',
                actor: $actor,
                subject: $user,
                request: $request,
            );

            return $user->fresh(['institutions', 'branches', 'roles', 'staffProfile']);
        });
    }

    public function update(User $actor, User $user, array $data, Request $request): User
    {
        $user->update(array_intersect_key($data, array_flip(['name', 'email', 'phone', 'username'])));
        $this->auditLogger->log(
            action: 'auth.user.updated',
            actor: $actor,
            subject: $user,
            request: $request,
        );

        return $user->fresh(['institutions', 'branches', 'roles', 'staffProfile']);
    }

    public function updateStatus(User $actor, User $user, string $status, Request $request): User
    {
        $oldStatus = $user->status;
        $user->forceFill([
            'status' => $status,
            'account_locked_until' => $status === 'locked' ? now()->addYear() : null,
        ])->save();

        $action = match ($status) {
            'active' => 'auth.user.activated',
            'suspended' => 'auth.user.suspended',
            'deactivated' => 'auth.user.deactivated',
            default => 'auth.user.locked',
        };
        $this->auditLogger->log(
            action: $action,
            actor: $actor,
            subject: $user,
            request: $request,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $status],
        );

        return $user->fresh();
    }
}
