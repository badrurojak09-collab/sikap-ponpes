<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('pengguna');
        $wajibSandi = $user ? 'nullable' : 'required';

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(\App\Models\User::DAFTAR_ROLE))],
            'telepon' => ['nullable', 'string', 'max:30'],
            'password' => [$wajibSandi, 'nullable', 'string', 'min:8', 'max:100'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
