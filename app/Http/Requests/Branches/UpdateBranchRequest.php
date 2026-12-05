<?php

namespace App\Http\Requests\Branches;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $branch = $this->route('branch');
        $branchId = $branch?->getKey();

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('branches', 'code')
                    ->where(fn ($query) => $query->where('institution_id', $branch?->institution_id))
                    ->ignore($branchId),
            ],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'staff_capacity' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'branch_type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'region' => ['sometimes', 'nullable', 'string', 'max:100'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_address' => ['sometimes', 'nullable', 'string'],
            'manager_user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'opened_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
