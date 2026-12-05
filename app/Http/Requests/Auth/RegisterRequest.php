<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseRequest;
use Illuminate\Foundation\Auth\User;

class RegisterRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'              => [
                'required',
                'string',
            ],
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];

    }

    /**
     * Customize the error messages (optional).
     */
    public function messages(): array
    {
        return [
            'email.unique'    => 'This email address is already registered.',
        ];
    }
}

