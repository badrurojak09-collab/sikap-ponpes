<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'tingkat' => ['required', Rule::in(['ringan', 'sedang', 'berat'])],
            'poin' => ['required', 'integer', 'min:1', 'max:500'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
