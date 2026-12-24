<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePelanggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->bisaInputPelanggaran() ?? false;
    }

    public function rules(): array
    {
        return [
            'santri_id' => ['required', 'exists:santri,id'],
            'kategori_id' => ['required', 'exists:kategori_pelanggaran,id'],
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'santri_id.required' => 'Santri wajib dipilih.',
            'kategori_id.required' => 'Kategori pelanggaran wajib dipilih.',
            'tanggal.required' => 'Tanggal kejadian wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'bukti.image' => 'Bukti harus berupa gambar.',
            'bukti.max' => 'Ukuran bukti maksimal 2 MB.',
        ];
    }
}
