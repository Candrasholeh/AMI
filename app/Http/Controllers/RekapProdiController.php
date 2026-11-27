<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Support\NilaiStandar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Rekapitulasi khusus prodi si auditi: perkembangan nilai tiap standar dari tahun ke tahun,
 * supaya prodi tahu ada peningkatan atau penurunan.
 */
class RekapProdiController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return redirect()->route('rekap.index');
        }
        if ($user->role !== 'auditi') {
            return redirect()->route('audit.index');
        }

        $batas = NilaiStandar::BATAS_SESUAI;

        $audits = collect();
        if ($user->prodi_id) {
            $audits = Audit::with(['prodi', 'fakultas', 'auditor', 'standars.macros.micros.items'])
                ->where('prodi_id', $user->prodi_id)
                ->whereNotNull('tanggal_mulai')
                ->get();
        }

        $namaProdi = $user->prodi?->nama_prodi;

        $perTahun = $audits->groupBy(fn ($a) => (int) $a->tanggal_mulai->year);

        $meta = [];                // key standar => ['title', 'urutan']
        $data = [];                // tahun => key standar => ['nilai', 'bab', 'kesimpulan', 'final']
        $belumDinilai = [];        // tahun => audit yang penilaiannya belum dibuka
        $tanpaPertanyaan = 0;

        foreach ($perTahun as $thn => $auditTahun) {
            $thn = (int) $thn;

            // Satu audit per tahun: yang terbaru
            $audit = $auditTahun
                ->sortBy(fn ($a) => $a->tanggal_mulai->format('Ymd') . str_pad((string) $a->id_audit, 10, '0', STR_PAD_LEFT))
                ->last();

            if ($audit->standars->isEmpty()) {
                $tanpaPertanyaan++;
                continue;
            }
            if ($audit->faseUntuk('auditor') === 'belum') {
                $belumDinilai[$thn] = $audit;
                continue;
            }

            $final = $audit->tahapKey() === 'selesai';

            foreach ($audit->standars as $standar) {
                $key = mb_strtolower(trim($standar->title));
                $hasil = NilaiStandar::hitung($standar);

                if ($hasil['nilai'] === null) {
                    continue;
                }

                if (!isset($meta[$key])) {
                    $meta[$key] = ['title' => $standar->title, 'urutan' => $standar->urutan];
                }

                $data[$thn][$key] = [
                    'nilai'      => $hasil['nilai'],
                    'bab'        => $hasil['bab'],
                    'kesimpulan' => $standar->catatan,
                    'final'      => $final,
                ];
            }
        }

        uasort($meta, fn ($a, $b) => $a['urutan'] <=> $b['urutan']);

        $tahunData = array_keys($data);
        sort($tahunData);

        // Tahun yang ditampilkan di grafik perkembangan: pilihan pengguna (centang tahun).
        // Bawaan saat halaman pertama dibuka: 3 tahun terbaru yang sudah ada nilainya.
        if ($request->has('g') || $request->has('bandingkan')) {
            $pilihan     = array_map('intval', (array) $request->input('bandingkan', []));
            $tahunGrafik = array_values(array_intersect($tahunData, $pilihan));
        } else {
            $tahunGrafik = array_slice($tahunData, -3);
        }

        // Tahun yang dilihat: pilihan pengguna, atau tahun terbaru yang sudah ada nilainya
        $tahunReq = $request->input('tahun');
        if (is_numeric($tahunReq) && in_array((int) $tahunReq, $tahunData, true)) {
            $tahun = (int) $tahunReq;
        } else {
            $tahun = empty($tahunData) ? null : max($tahunData);
        }

        // Tahun pembanding: tahun terdekat sebelum tahun yang dilihat
        $sebelumnya = null;
        foreach ($tahunData as $t) {
            if ($tahun !== null && $t < $tahun) {
                $sebelumnya = $t;
            }
        }

        // Rata-rata seluruh standar per tahun
        $ringkas = [];
        foreach ($data as $thn => $perStandar) {
            $ringkas[$thn] = round(array_sum(array_column($perStandar, 'nilai')) / count($perStandar), 2);
        }

        // Perubahan terhadap tahun pembanding (positif = naik)
        $perubahan = ['umum' => null, 'standar' => [], 'bab' => []];
        if ($tahun !== null && $sebelumnya !== null) {
            $perubahan['umum'] = round($ringkas[$tahun] - $ringkas[$sebelumnya], 2);

            foreach ($data[$tahun] as $key => $sekarang) {
                $lalu = $data[$sebelumnya][$key] ?? null;
                if (!$lalu) {
                    continue;
                }
                $perubahan['standar'][$key] = round($sekarang['nilai'] - $lalu['nilai'], 2);

                $babLalu = [];
                foreach ($lalu['bab'] as $b) {
                    $babLalu[mb_strtolower(trim($b['title']))] = $b['nilai'];
                }
                foreach ($sekarang['bab'] as $b) {
                    $kb = mb_strtolower(trim($b['title']));
                    if (isset($babLalu[$kb])) {
                        $perubahan['bab'][$key][$kb] = round($b['nilai'] - $babLalu[$kb], 2);
                    }
                }
            }
        }

        return view('rekap.prodi', compact(
            'batas', 'namaProdi', 'meta', 'data', 'tahunData', 'tahunGrafik', 'tahun', 'sebelumnya',
            'ringkas', 'perubahan', 'belumDinilai', 'tanpaPertanyaan'
        ));
    }
}