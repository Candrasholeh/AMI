<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Akun saya (khusus Auditi): hanya NAMA yang bisa diubah.
 * Dipakai saat ketua prodi berganti: akun yang sama tetap dipakai, cukup nama diganti.
 * Username, password, peran, fakultas, dan prodi tetap diatur admin.
 */
class AkunController extends Controller
{
    public function edit()
    {
        $user = Auth::user();

        if ($user->role !== 'auditi') {
            return redirect()->route($user->role === 'admin' ? 'admin.dashboard' : 'audit.index');
        }

        $user->loadMissing(['fakultas', 'prodi']);

        return view('akun.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'auditi') {
            abort(403);
        }

        // Hanya field "nama" yang dibaca; field lain di request diabaikan.
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.min'      => 'Nama terlalu pendek (minimal 3 huruf).',
            'nama.max'      => 'Nama terlalu panjang (maksimal 255 huruf).',
        ]);

        $user->nama = $request->nama;
        $user->save();

        return redirect()->route('akun.edit')->with('success', 'Nama berhasil diperbarui.');
    }
}