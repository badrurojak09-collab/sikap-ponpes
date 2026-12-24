<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $daftar = AuditLog::query()
            ->with('user')
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->string('aksi')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->filled('cari'), fn ($q) => $q->where('aksi', 'like', '%'.$request->string('cari').'%'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'daftar' => $daftar,
            'daftarAksi' => AuditLog::query()->distinct()->orderBy('aksi')->pluck('aksi'),
            'daftarUser' => User::orderBy('name')->get(),
        ]);
    }
}
