<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Jadwal audit untuk Auditor dan Auditi.
 * Berbeda dengan Beranda (hanya audit yang sudah dimulai), Jadwal juga menampilkan audit yang
 * akan datang, supaya auditor dan auditi sama-sama tahu kapan mulai dan kapan berakhirnya.
 */
class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // Admin punya halaman jadwal sendiri di Kelola Audit
        if ($user->role === 'admin') {
            return redirect()->route('audit.index');
        }

        // Auditor: audit yang ditugaskan kepadanya. Auditi: audit untuk prodinya.
        $dasar = Audit::query();
        if ($user->role === 'auditor') {
            $dasar->where('auditor_id', $user->id);
        } elseif ($user->prodi_id) {
            $dasar->where('prodi_id', $user->prodi_id);
        } else {
            $dasar->whereRaw('1 = 0'); // auditi tanpa prodi: tidak ada jadwal
        }

        // Tahun = tahun tanggal mulai (dari lama ke baru untuk menentukan bawaan)
        $tahunAsc = (clone $dasar)
            ->whereNotNull('tanggal_mulai')
            ->selectRaw('YEAR(tanggal_mulai) as tahun')
            ->distinct()
            ->orderBy('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->values();

        $sekarang = (int) now()->year;
        $tahunReq = $request->input('tahun');

        if ($tahunReq === 'semua') {
            $tahun = null;
        } elseif (is_numeric($tahunReq)) {
            $tahun = (int) $tahunReq;
        } elseif ($tahunAsc->contains($sekarang)) {
            $tahun = $sekarang;
        } else {
            // Tidak ada audit tahun ini: pakai tahun terdekat ke depan, atau tahun terbaru yang ada
            $tahun = $tahunAsc->first(fn ($t) => $t > $sekarang) ?? $tahunAsc->last();
        }

        $query = (clone $dasar)->with(['fakultas', 'prodi', 'auditor']);
        if ($tahun) {
            $query->whereYear('tanggal_mulai', $tahun);
        }
        // Terbaru di atas (tanggal, bulan, dan tahun terbaru paling atas)
        $audits = $query->orderByDesc('tanggal_mulai')->orderBy('nama_audit')->get();

        $daftarTahun = $tahunAsc->sortDesc()->values();
        $tahunDepan  = $tahun ? $tahunAsc->filter(fn ($t) => $t > $tahun)->values() : collect();

        return view('jadwal.index', compact('audits', 'daftarTahun', 'tahun', 'tahunDepan'));
    }
}