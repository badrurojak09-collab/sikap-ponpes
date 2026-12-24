<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenjangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $jenjang = $this->route('jenjang');

        return [
            'nama' => ['required', 'string', 'max:80', Rule::unique('jenjang', 'nama')->ignore($jenjang?->id)],
            'kode' => ['required', 'string', 'max:20', Rule::unique('jenjang', 'kode')->ignore($jenjang?->id)],
            'urutan' => ['required', 'integer', 'min:1', 'max:99'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
