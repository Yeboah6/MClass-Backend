<?php

namespace App\Services\Institutions;

use App\Models\Institution;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InstitutionService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function paginate(User $actor, array $filters = [], int $perPage = 15)
    {
        $query = Institution::query()->withCount(['branches', 'staffProfiles', 'courses', 'courseEnrollments']);

        if (! $actor->isPlatformWide()) {
            $institutionIds = $actor->institutions()
                ->wherePivot('membership_status', 'active')
                ->pluck('institutions.id');

            $roleInstitutionIds = $actor->roles()
                ->whereNotNull('user_role.institution_id')
                ->pluck('user_role.institution_id');

            $query->whereIn('institutions.id', $institutionIds->merge($roleInstitutionIds)->unique());
        }

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('registration_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if (! empty($filters['institution_type'])) {
            $query->where('institution_type', (string) $filters['institution_type']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function create(User $actor, array $data, Request $request): Institution
    {
        if (! $actor->isPlatformWide()) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $data, $request): Institution {
            $code = $data['code'] ?? $data['slug'] ?? Str::slug($data['name']);
            $code = Str::slug($code);

            $institution = Institution::create([
                ...$data,
                'slug' => $code,
                'status' => $data['status'] ?? 'active',
                'activated_at' => ($data['status'] ?? 'active') === 'active' ? now() : null,
            ]);

            $this->auditLogger->log(
                action: 'institution.created',
                actor: $actor,
                subject: $institution,
                request: $request,
                institutionId: $institution->getKey(),
                newValues: $institution->only([
                    'name', 'slug', 'institution_type', 'status', 'country', 'region', 'city',
                ]),
            );

            return $institution->loadCount(['branches', 'staffProfiles', 'courses', 'courseEnrollments']);
        });
    }

    public function update(User $actor, Institution $institution, array $data, Request $request): Institution
    {
        return DB::transaction(function () use ($actor, $institution, $data, $request): Institution {
            $oldValues = $institution->only([
                'name', 'slug', 'institution_type', 'status', 'country', 'region', 'city',
            ]);

            if (isset($data['code']) || isset($data['slug'])) {
                $data['slug'] = Str::slug((string) ($data['code'] ?? $data['slug']));
            }
            unset($data['code']);

            $institution->update($data);

            $this->auditLogger->log(
                action: 'institution.updated',
                actor: $actor,
                subject: $institution,
                request: $request,
                institutionId: $institution->getKey(),
                oldValues: $oldValues,
                newValues: $institution->only([
                    'name', 'slug', 'institution_type', 'status', 'country', 'region', 'city',
                ]),
            );

            return $institution->fresh()->loadCount(['branches', 'staffProfiles', 'courses', 'courseEnrollments']);
        });
    }

    public function updateStatus(User $actor, Institution $institution, string $status, Request $request): Institution
    {
        $oldStatus = $institution->status;
        $institution->status = $status;
        $institution->activated_at = $status === 'active' ? ($institution->activated_at ?? now()) : $institution->activated_at;
        $institution->onboarding_status = match ($status) {
            'active' => 'active',
            'suspended' => 'suspended',
            'deactivated', 'inactive' => 'inactive',
            default => $institution->onboarding_status,
        };
        $institution->save();

        $this->auditLogger->log(
            action: match ($status) {
                'active' => 'institution.activated',
                'suspended' => 'institution.suspended',
                default => 'institution.deactivated',
            },
            actor: $actor,
            subject: $institution,
            request: $request,
            institutionId: $institution->getKey(),
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $status],
        );

        return $institution->fresh()->loadCount(['branches', 'staffProfiles', 'courses', 'courseEnrollments']);
    }

    public function uploadLogo(User $actor, Institution $institution, UploadedFile $logo, Request $request): Institution
    {
        $oldPath = $institution->logo_path;
        $path = $logo->store('institutions/'.$institution->getKey().'/logos', 'public');

        $institution->logo_path = $path;
        $institution->save();

        if (is_string($oldPath) && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->auditLogger->log(
            action: 'institution.logo.updated',
            actor: $actor,
            subject: $institution,
            request: $request,
            institutionId: $institution->getKey(),
            metadata: ['logo_path' => $path],
        );

        return $institution->fresh();
    }

    public function removeLogo(User $actor, Institution $institution, Request $request): Institution
    {
        if (is_string($institution->logo_path)) {
            Storage::disk('public')->delete($institution->logo_path);
        }

        $institution->logo_path = null;
        $institution->save();

        $this->auditLogger->log(
            action: 'institution.logo.removed',
            actor: $actor,
            subject: $institution,
            request: $request,
            institutionId: $institution->getKey(),
        );

        return $institution->fresh();
    }
}
