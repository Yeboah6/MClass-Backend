<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class TransferStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'destination_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
