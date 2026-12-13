<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Fakultas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['fakultas', 'prodi'])->latest()->get();
        $fakultas = Fakultas::with('prodis')->get();

        // Dipakai view untuk menentukan apakah admin terakhir (tidak boleh dihapus)
        $jumlahAdmin = User::where('role', 'admin')->count();

        return view('users.index', compact('users', 'fakultas', 'jumlahAdmin'));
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

    public function destroy(Request $request, $id)
    {
        $aktor = Auth::user();
        $target = User::findOrFail($id);

        // 1) Tidak boleh menghapus akun yang sedang dipakai sendiri
        if ($target->id === $aktor->id) {
            return back()->with('error', 'Akun yang sedang Anda pakai tidak dapat dihapus. Masuk dengan akun admin lain untuk menghapusnya.');
        }

        // 2) Menghapus akun ADMIN wajib konfirmasi password milik admin yang sedang login
        if ($target->role === 'admin') {
            $konfirmasi = (string) $request->input('konfirmasi_password');
            if ($konfirmasi === '' || !Hash::check($konfirmasi, $aktor->password)) {
                return back()->with('error', 'Password konfirmasi kosong atau salah. Admin tidak dihapus.');
            }
        }

        // 3) Pengecekan "minimal satu admin" dilakukan di dalam transaksi dengan penguncian baris,
        //    sehingga dua penghapusan yang terjadi bersamaan diproses satu per satu (bukan paralel).
        $pesanError = DB::transaction(function () use ($target, $aktor) {
            // Kunci seluruh baris admin; proses lain yang menghapus admin harus menunggu di sini.
            $admins = User::where('role', 'admin')->orderBy('id')->lockForUpdate()->get();

            // Admin yang melakukan aksi harus masih ada (bisa saja baru saja dihapus admin lain).
            if (!$admins->contains('id', $aktor->id)) {
                return 'Akun Anda sudah tidak aktif sebagai admin, sehingga aksi dibatalkan.';
            }

            $terkini = User::lockForUpdate()->find($target->id);
            if (!$terkini) {
                return 'Pengguna tersebut sudah tidak ada (mungkin sudah dihapus admin lain).';
            }

            // Hitung ulang sisa admin DI DALAM kunci, setelah target dikeluarkan.
            if ($terkini->role === 'admin' && $admins->where('id', '!=', $terkini->id)->count() < 1) {
                return 'Admin terakhir tidak dapat dihapus. Buat akun admin lain terlebih dahulu.';
            }

            $terkini->delete();

            if ($terkini->role === 'admin') {
                Log::warning('Akun admin dihapus', [
                    'dihapus_oleh'   => $aktor->username,
                    'akun_dihapus'   => $terkini->username,
                    'sisa_admin'     => $admins->count() - 1,
                ]);
            }

            return null;
        }, 3); // ulangi sampai 3x bila terjadi deadlock

        if ($pesanError) {
            return back()->with('error', $pesanError);
        }

        return back()->with('success', "User {$target->username} berhasil dihapus.");
    }
}