<?php

namespace App\Support\User;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserProfileService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function update(User $user, array $data, Request $request): User
    {
        $user->update(array_intersect_key($data, array_flip([
            'name', 'phone', 'preferred_language', 'timezone',
        ])));

        $this->auditLogger->log(
            action: 'profile.updated',
            actor: $user,
            subject: $user,
            request: $request,
        );

        return $user->fresh(['staffProfile']);
    }

    public function uploadAvatar(User $user, UploadedFile $avatar, Request $request): string
    {
        $path = $avatar->store('avatars', config('filesystems.default'));
        $oldPath = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path])->save();

        if ($oldPath) {
            Storage::disk(config('filesystems.default'))->delete($oldPath);
        }

        $this->auditLogger->log(
            action: 'profile.avatar.updated',
            actor: $user,
            subject: $user,
            request: $request,
        );

        return $path;
    }

    public function removeAvatar(User $user, Request $request): void
    {
        if ($user->avatar_path) {
            Storage::disk(config('filesystems.default'))->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        $this->auditLogger->log(
            action: 'profile.avatar.removed',
            actor: $user,
            subject: $user,
            request: $request,
        );
    }
}
