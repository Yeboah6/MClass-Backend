<?php

namespace App\Http\Requests\Branches;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageBranchMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'assignment_status' => ['sometimes', Rule::in(['active', 'inactive', 'suspended'])],
            'assigned_at' => ['nullable', 'date'],
        ];

        if ($this->isMethod('POST')) {
            $rules['user_id'] = ['required', 'integer', 'exists:users,id'];
        }

        return $rules;
    }
}
