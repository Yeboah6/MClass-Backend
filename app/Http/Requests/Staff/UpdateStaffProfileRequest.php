<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['sometimes', 'nullable', 'integer', 'exists:branches,id'],
            'employee_number' => ['sometimes', 'nullable', 'string', 'max:80'],
            'department' => ['sometimes', 'nullable', 'string', 'max:150'],
            'job_title' => ['sometimes', 'nullable', 'string', 'max:150'],
            'employment_type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'employment_status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'date_of_employment' => ['sometimes', 'nullable', 'date'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:30'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
            'additional_information' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
