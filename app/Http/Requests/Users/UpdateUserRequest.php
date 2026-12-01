<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,'.$this->route('user')?->getKey()],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'unique:users,phone,'.$this->route('user')?->getKey()],
            'username' => ['sometimes', 'nullable', 'string', 'max:100', 'unique:users,username,'.$this->route('user')?->getKey()],
        ];
    }
}
