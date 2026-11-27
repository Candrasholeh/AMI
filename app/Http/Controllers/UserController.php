<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Fakultas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['fakultas', 'prodi'])->latest()->get();
        $fakultas = Fakultas::with('prodis')->get();

        return view('users.index', compact('users', 'fakultas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama'        => 'required|string|max:255',
            'username'    => 'required|string|unique:users,username|max:255',
            'password'    => 'required|string|min:4',
            'role'        => 'required|in:admin,auditor,auditi',
            // Fakultas & prodi wajib hanya untuk role auditi
            'fakultas_id' => 'required_if:role,auditi|nullable|exists:fakultas,id',
            'prodi_id'    => 'required_if:role,auditi|nullable|exists:prodis,id',
        ]);

        $isAuditi = $request->role === 'auditi';

        User::create([
            'nama'        => $request->nama,
            'username'    => $request->username,
            'password'    => Hash::make($request->password),
            'fakultas_id' => $isAuditi ? $request->fakultas_id : null,
            'prodi_id'    => $isAuditi ? $request->prodi_id : null,
            'role'        => $request->role,
        ]);

        return back()->with('success', "User {$request->nama} ({$request->username}) berhasil dibuat!");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->username === 'admin') {
            return back()->with('error', 'Akun Admin utama dilindungi dan tidak dapat dihapus.');
        }

        $username = $user->username;
        $user->delete();

        return back()->with('success', "User {$username} berhasil dihapus.");
    }
}