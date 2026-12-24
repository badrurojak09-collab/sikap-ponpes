<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /** Kolom yang tidak perlu dicatat di audit log. */
    private const ABAIKAN = ['password', 'remember_token', 'updated_at', 'created_at'];

    /**
     * Catat satu aksi ke audit_logs.
     */
    public function catat(
        string $aksi,
        ?Model $model = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'model_type' => $model ? $model::class : null,
            'model_id' => $model?->getKey(),
            'data_lama' => $dataLama ? Arr::except($dataLama, self::ABAIKAN) : null,
            'data_baru' => $dataBaru ? Arr::except($dataBaru, self::ABAIKAN) : null,
            'ip' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }

    /**
     * Catat perubahan atribut model (dirty) sebelum/sesudah simpan.
     */
    public function catatPerubahan(string $aksi, Model $model, array $sebelum): AuditLog
    {
        $sesudah = $model->fresh()?->getAttributes() ?? [];

        return $this->catat($aksi, $model, $sebelum, $sesudah);
    }
}
