<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFiturWaliAktif
{
    /** Area wali hanya terbuka bila admin mengaktifkan fitur wali santri. */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Pengaturan::nyala('wali_fitur_aktif', false)) {
            abort(403, 'Fitur wali santri sedang tidak diaktifkan oleh pengelola pondok.');
        }

        return $next($request);
    }
}
