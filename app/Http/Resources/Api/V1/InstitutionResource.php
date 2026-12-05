<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class InstitutionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Institution $institution */
        $institution = $this->resource;

        return [
            'id' => $institution->getKey(),
            'name' => $institution->name,
            'code' => $institution->slug,
            'slug' => $institution->slug,
            'institution_type' => $institution->institution_type,
            'registration_number' => $institution->registration_number,
            'legal_name' => $institution->legal_name,
            'email' => $institution->email,
            'phone' => $institution->phone,
            'website' => $institution->website,
            'logo_url' => $institution->logo_path
                ? Storage::disk('public')->url($institution->logo_path)
                : null,
            'status' => $institution->status,
            'settings' => $institution->settings,
            'country' => $institution->country,
            'region' => $institution->region,
            'city' => $institution->city,
            'address' => $institution->address,
            'contact_person' => $institution->contact_person,
            'contact_person_email' => $institution->contact_person_email,
            'contact_person_phone' => $institution->contact_person_phone,
            'timezone' => $institution->timezone,
            'onboarding_status' => $institution->onboarding_status,
            'activated_at' => $institution->activated_at,
            'created_at' => $institution->created_at,
            'updated_at' => $institution->updated_at,
            'statistics' => [
                'branches' => (int) ($institution->branches_count ?? $institution->branches()->count()),
                'staff' => (int) ($institution->staff_profiles_count ?? $institution->staffProfiles()->count()),
                'courses' => (int) ($institution->courses_count ?? $institution->courses()->count()),
                'enrollments' => (int) ($institution->course_enrollments_count ?? $institution->courseEnrollments()->count()),
            ],
        ];
    }
}
