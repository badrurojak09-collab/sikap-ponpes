<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Hash;

class PenggunaController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index()
    {
        return view('pengguna.index', [
            'daftar' => User::orderBy('role')->orderBy('name')->paginate(20),
            'role' => User::DAFTAR_ROLE,
        ]);
    }

    public function create()
    {
        return view('pengguna.form', [
            'pengguna' => new User(['role' => User::ROLE_USTAZ, 'aktif' => true]),
            'role' => User::DAFTAR_ROLE,
        ]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');
        $data['password'] = Hash::make($data['password']);

        $pengguna = User::create($data);
        $this->audit->catat('tambah_pengguna', $pengguna, null, $pengguna->only(['name', 'email', 'role', 'aktif']));

        return redirect()->route('pengguna.index')->with('sukses', 'Akun pengguna dibuat.');
    }

    public function edit(User $pengguna)
    {
        return view('pengguna.form', [
            'pengguna' => $pengguna,
            'role' => User::DAFTAR_ROLE,
        ]);
    }

    public function update(UserRequest $request, User $pengguna)
    {
        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $data['aktif'] = $request->boolean('aktif');
        $lama = $pengguna->only(['name', 'email', 'role', 'aktif']);
        $pengguna->update($data);

        $this->audit->catat('ubah_pengguna', $pengguna, $lama, $pengguna->fresh()->only(['name', 'email', 'role', 'aktif']));

        return redirect()->route('pengguna.index')->with('sukses', 'Akun pengguna diperbarui.');
    }

    public function destroy(User $pengguna)
    {
        if ($pengguna->id === auth()->id()) {
            return back()->with('galat', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $lama = $pengguna->only(['name', 'email', 'role']);
        $pengguna->delete();
        $this->audit->catat('hapus_pengguna', null, $lama, null);

        return back()->with('sukses', 'Akun pengguna dihapus.');
    }
}
