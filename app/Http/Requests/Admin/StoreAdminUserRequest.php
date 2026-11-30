<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'Admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'contact' => ['required', 'string', 'regex:/^\d{11}$/'],

            'branch_code' => ['required', 'integer', Rule::exists('branches', 'id')],

            'userName' => [
                'required',
                'string',
                'lowercase',
                'alpha_dash',
                'min:5',
                'max:255',
                Rule::unique('users', 'userName'),
            ],

            'employee_id' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'employee_id'),
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
            ],

            'password_confirmation' => ['required', 'string'],

            'position' => ['required', 'string', 'max:255', Rule::exists('positions', 'value')],

            // Server-controlled fields.
            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'role' => ['prohibited'],
            'branch' => ['prohibited'],
            'signature' => ['prohibited'],
            'profile_picture' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'remember_token' => ['prohibited'],
        ];
    }
}
