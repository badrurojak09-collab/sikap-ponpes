<?php

namespace App\Http\Requests;

use App\Models\Pengaturan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SantriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $santri = $this->route('santri');
        $waliWajib = Pengaturan::nyala('wali_wajib', false);

        $rules = [
            'nis' => ['required', 'string', 'max:30', Rule::unique('santri', 'nis')->ignore($santri?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenjang_id' => ['required', 'exists:jenjang,id'],
            'tahun_masuk' => ['required', 'integer', 'min:1400', 'max:2100'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'keluar'])],
            'kamar' => ['nullable', 'string', 'max:60'],
            'asrama' => ['nullable', 'string', 'max:80'],
            'nama_wali' => [$waliWajib ? 'required' : 'nullable', 'string', 'max:150'],
            'telepon_wali' => [$waliWajib ? 'required' : 'nullable', 'string', 'max:30'],
            'wali_user_id' => ['nullable', 'exists:users,id'],
            'pembimbing_id' => ['nullable', 'exists:users,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nis.unique' => 'NIS sudah dipakai santri lain.',
            'nama_wali.required' => 'Data wali wajib diisi karena pengaturan wali mewajibkan.',
            'telepon_wali.required' => 'Telepon wali wajib diisi karena pengaturan wali mewajibkan.',
        ];
    }
}
