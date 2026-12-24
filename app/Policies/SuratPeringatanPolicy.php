<?php

namespace App\Policies;

use App\Models\SuratPeringatan;
use App\Models\User;

class SuratPeringatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaf() || $user->isPemilik();
    }

    public function view(User $user, SuratPeringatan $sp): bool
    {
        if ($user->isWali()) {
            return \App\Models\Pengaturan::nyala('wali_fitur_aktif', false)
                && (int) $sp->santri?->wali_user_id === (int) $user->id
                && $sp->status === 'terbit';
        }

        return $user->isStaf() || $user->isPemilik();
    }

    /** Usulan/eskalasi SP dari ustaz, keamanan, atau admin. */
    public function ajukan(User $user, SuratPeringatan $sp): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_KEAMANAN, User::ROLE_USTAZ], true)
            && in_array($sp->status, ['draft', 'ditolak'], true);
    }

    /** Verifikasi awal hanya oleh Keamanan. */
    public function verifikasi(User $user, SuratPeringatan $sp): bool
    {
        return $user->isKeamanan() && $sp->status === 'menunggu_keamanan';
    }

    /** Approval final hanya oleh Pengasuh. */
    public function setujui(User $user, SuratPeringatan $sp): bool
    {
        return $user->isPengasuh() && $sp->status === 'menunggu_pengasuh';
    }

    public function tolak(User $user, SuratPeringatan $sp): bool
    {
        if (! in_array($sp->status, ['menunggu_keamanan', 'menunggu_pengasuh'], true)) {
            return false;
        }

        return ($user->isKeamanan() && $sp->status === 'menunggu_keamanan')
            || ($user->isPengasuh() && $sp->status === 'menunggu_pengasuh');
    }

    public function batalkan(User $user, SuratPeringatan $sp): bool
    {
        return $user->isAdmin() && ! in_array($sp->status, ['dibatalkan'], true);
    }

    /** Cetak/unduh PDF hanya untuk SP yang sudah resmi terbit. */
    public function cetak(User $user, SuratPeringatan $sp): bool
    {
        if ($user->isWali()) {
            return \App\Models\Pengaturan::nyala('wali_fitur_aktif', false)
                && (int) $sp->santri?->wali_user_id === (int) $user->id
                && $sp->status === 'terbit';
        }

        return ($user->isStaf() || $user->isPemilik()) && $sp->status === 'terbit';
    }
}
