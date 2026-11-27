<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Kelola daftar Fakultas dan Program Studi (khusus admin).
 *
 * PENTING: di database, audits.fakultas_id / prodi_id memakai ON DELETE CASCADE, jadi menghapus
 * fakultas/prodi akan ikut menghapus audit. Karena itu penghapusan diblokir selama masih dipakai
 * oleh audit atau pengguna.
 */
class UnitController extends Controller
{
    public function index()
    {
        $fakultas = Fakultas::withCount('prodis')
            ->with(['prodis' => fn ($q) => $q->orderBy('nama_prodi')])
            ->orderBy('nama_fakultas')
            ->get();

        // Id fakultas/prodi yang sedang dipakai audit atau pengguna (untuk menonaktifkan tombol hapus)
        $fakultasDipakai = Audit::pluck('fakultas_id')
            ->merge(User::whereNotNull('fakultas_id')->pluck('fakultas_id'))
            ->unique()->flip();

        $prodiDipakai = Audit::pluck('prodi_id')
            ->merge(User::whereNotNull('prodi_id')->pluck('prodi_id'))
            ->unique()->flip();

        return view('unit.index', compact('fakultas', 'fakultasDipakai', 'prodiDipakai'));
    }

    // ---------------------------------------------------------------- Fakultas

    public function storeFakultas(Request $request)
    {
        $request->merge(['nama_fakultas' => trim((string) $request->input('nama_fakultas'))]);

        $request->validate([
            'nama_fakultas' => ['required', 'string', 'max:255', Rule::unique('fakultas', 'nama_fakultas')],
        ], $this->pesan());

        $fakultas = new Fakultas();
        $fakultas->nama_fakultas = $request->nama_fakultas;
        $fakultas->save();

        return back()->with('success', 'Fakultas berhasil ditambahkan. Sekarang tambahkan program studinya.')
                     ->with('buka', $fakultas->id);
    }

    public function updateFakultas(Request $request, $id)
    {
        $fakultas = Fakultas::findOrFail($id);
        $request->merge(['nama_fakultas' => trim((string) $request->input('nama_fakultas'))]);

        $request->validate([
            'nama_fakultas' => ['required', 'string', 'max:255', Rule::unique('fakultas', 'nama_fakultas')->ignore($fakultas->id)],
        ], $this->pesan());

        $fakultas->nama_fakultas = $request->nama_fakultas;
        $fakultas->save();

        return back()->with('success', 'Nama fakultas berhasil diperbarui.')->with('buka', $fakultas->id);
    }

    public function destroyFakultas($id)
    {
        $fakultas = Fakultas::withCount('prodis')->findOrFail($id);
        $prodiIds = Prodi::where('fakultas_id', $fakultas->id)->pluck('id');

        $jumlahAudit = Audit::where('fakultas_id', $fakultas->id)->orWhereIn('prodi_id', $prodiIds)->count();
        $jumlahUser  = User::where('fakultas_id', $fakultas->id)->orWhereIn('prodi_id', $prodiIds)->count();

        if ($jumlahAudit > 0 || $jumlahUser > 0) {
            return back()->with('error', $this->pesanDipakai($fakultas->nama_fakultas, $jumlahAudit, $jumlahUser))
                         ->with('buka', $fakultas->id);
        }

        $fakultas->delete(); // program studi di dalamnya ikut terhapus

        return back()->with('success', 'Fakultas "' . $fakultas->nama_fakultas . '" berhasil dihapus.');
    }

    // ------------------------------------------------------------------- Prodi

    public function storeProdi(Request $request, $fakultasId)
    {
        $fakultas = Fakultas::findOrFail($fakultasId);
        $request->merge(['nama_prodi' => trim((string) $request->input('nama_prodi'))]);

        $request->validate([
            'nama_prodi' => ['required', 'string', 'max:255',
                Rule::unique('prodis', 'nama_prodi')->where('fakultas_id', $fakultas->id)],
        ], $this->pesan());

        $prodi = new Prodi();
        $prodi->fakultas_id = $fakultas->id;
        $prodi->nama_prodi  = $request->nama_prodi;
        $prodi->save();

        return back()->with('success', 'Program studi berhasil ditambahkan.')->with('buka', $fakultas->id);
    }

    public function updateProdi(Request $request, $id)
    {
        $prodi = Prodi::findOrFail($id);
        $request->merge(['nama_prodi' => trim((string) $request->input('nama_prodi'))]);

        $request->validate([
            'nama_prodi' => ['required', 'string', 'max:255',
                Rule::unique('prodis', 'nama_prodi')->where('fakultas_id', $prodi->fakultas_id)->ignore($prodi->id)],
        ], $this->pesan());

        $prodi->nama_prodi = $request->nama_prodi;
        $prodi->save();

        return back()->with('success', 'Nama program studi berhasil diperbarui.')->with('buka', $prodi->fakultas_id);
    }

    public function destroyProdi($id)
    {
        $prodi = Prodi::findOrFail($id);

        $jumlahAudit = Audit::where('prodi_id', $prodi->id)->count();
        $jumlahUser  = User::where('prodi_id', $prodi->id)->count();

        if ($jumlahAudit > 0 || $jumlahUser > 0) {
            return back()->with('error', $this->pesanDipakai($prodi->nama_prodi, $jumlahAudit, $jumlahUser))
                         ->with('buka', $prodi->fakultas_id);
        }

        $prodi->delete();

        return back()->with('success', 'Program studi "' . $prodi->nama_prodi . '" berhasil dihapus.')
                     ->with('buka', $prodi->fakultas_id);
    }

    // ----------------------------------------------------------------- Helper

    private function pesanDipakai(string $nama, int $audit, int $user): string
    {
        $bagian = [];
        if ($audit > 0) $bagian[] = "$audit audit";
        if ($user > 0)  $bagian[] = "$user pengguna";

        return '"' . $nama . '" tidak bisa dihapus karena masih dipakai oleh ' . implode(' dan ', $bagian)
            . '. Hapus atau pindahkan data tersebut terlebih dahulu.';
    }

    private function pesan(): array
    {
        return [
            'nama_fakultas.required' => 'Nama fakultas wajib diisi.',
            'nama_fakultas.max'      => 'Nama fakultas terlalu panjang (maksimal 255 huruf).',
            'nama_fakultas.unique'   => 'Fakultas dengan nama itu sudah ada.',
            'nama_prodi.required'    => 'Nama program studi wajib diisi.',
            'nama_prodi.max'         => 'Nama program studi terlalu panjang (maksimal 255 huruf).',
            'nama_prodi.unique'      => 'Program studi dengan nama itu sudah ada di fakultas ini.',
        ];
    }
}