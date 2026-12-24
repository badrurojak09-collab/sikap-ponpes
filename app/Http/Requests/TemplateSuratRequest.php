<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TemplateSuratRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'kop' => ['required', 'string', 'max:2000'],
            'isi' => ['required', 'string', 'max:20000'],
            'catatan_kaki' => ['nullable', 'string', 'max:2000'],
            'nama_keamanan' => ['nullable', 'string', 'max:120'],
            'jabatan_keamanan' => ['nullable', 'string', 'max:120'],
            'nama_pengasuh' => ['nullable', 'string', 'max:120'],
            'jabatan_pengasuh' => ['nullable', 'string', 'max:120'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }
}
