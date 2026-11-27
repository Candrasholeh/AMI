<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Support\NilaiStandar;
use Illuminate\Http\Request;

class RekapController extends Controller
{
    /**
     * Rekapitulasi per standar (Tri Dharma) untuk satu tahun, plus perbandingan antar tahun.
     *
     * - Tahun = tahun tanggal mulai audit.
     * - Dalam satu tahun, satu prodi dihitung sekali: memakai audit terbarunya.
     * - Sesuai bila nilai standar >= batas (3.00). Prodi yang penilaian auditornya belum dibuka
     *   dipisahkan sebagai "belum dinilai" dan tidak ikut dihitung.
     */
    public function index(Request $request)
    {
        $batas = NilaiStandar::BATAS_SESUAI;

        $audits = Audit::with(['fakultas', 'prodi', 'auditor', 'standars.macros.micros.items'])
            ->whereNotNull('tanggal_mulai')
            ->get();

        $perTahun    = $audits->groupBy(fn ($a) => (int) $a->tanggal_mulai->year);
        $daftarTahun = $perTahun->keys()->map(fn ($t) => (int) $t)->sortDesc()->values();

        $tahunReq = $request->input('tahun');
        if (is_numeric($tahunReq) && $daftarTahun->contains((int) $tahunReq)) {
            $tahun = (int) $tahunReq;
        } else {
            $tahun = $daftarTahun->contains((int) now()->year) ? (int) now()->year : $daftarTahun->first();
        }

        $meta  = [];   // key standar => ['title', 'urutan']
        $tren  = [];   // key standar => tahun => ['sesuai', 'dinilai', 'rata', 'persen']
        $kotak = [];   // key standar => rincian untuk tahun terpilih
        $tanpaPertanyaan = 0;

        foreach ($perTahun as $thn => $auditTahun) {
            $thn = (int) $thn;

            // Satu audit per prodi per tahun: yang terbaru
            $terpilih = $auditTahun
                ->sortBy(fn ($a) => $a->tanggal_mulai->format('Ymd') . str_pad((string) $a->id_audit, 10, '0', STR_PAD_LEFT))
                ->groupBy('prodi_id')
                ->map(fn ($grup) => $grup->last());

            $hitung = [];

            foreach ($terpilih as $audit) {
                if ($audit->standars->isEmpty()) {
                    if ($thn === $tahun) {
                        $tanpaPertanyaan++;
                    }
                    continue;
                }

                $masukPenilaian = $audit->faseUntuk('auditor') !== 'belum';
                $final = $audit->tahapKey() === 'selesai';

                foreach ($audit->standars as $standar) {
                    $key = mb_strtolower(trim($standar->title));

                    if (!isset($meta[$key])) {
                        $meta[$key] = ['title' => $standar->title, 'urutan' => $standar->urutan];
                    }
                    if (!isset($hitung[$key])) {
                        $hitung[$key] = ['sesuai' => 0, 'belum' => 0, 'jumlah' => 0.0];
                    }

                    $hasil   = NilaiStandar::hitung($standar);
                    $nilai   = $hasil['nilai'];
                    $dinilai = $masukPenilaian && $nilai !== null;

                    if ($dinilai) {
                        $hitung[$key][$nilai >= $batas ? 'sesuai' : 'belum']++;
                        $hitung[$key]['jumlah'] += $nilai;
                    }

                    // Rincian lengkap hanya untuk tahun yang sedang dilihat
                    if ($thn === $tahun) {
                        if (!isset($kotak[$key])) {
                            $kotak[$key] = ['sesuai' => [], 'belum' => [], 'belumDinilai' => []];
                        }

                        $baris = [
                            'audit'      => $audit,
                            'nilai'      => $nilai,
                            'bab'        => $hasil['bab'],
                            'final'      => $final,
                            'kesimpulan' => $standar->catatan,
                            'alasan'     => null,
                        ];

                        if (!$dinilai) {
                            if (!$masukPenilaian) {
                                $mulai = $audit->mulaiUntuk('auditor');
                                $baris['alasan'] = 'Penilaian auditor baru dibuka ' . ($mulai ? $mulai->format('d M Y') : '-');
                            } else {
                                $baris['alasan'] = 'Standar ini belum memiliki indikator';
                            }
                            $kotak[$key]['belumDinilai'][] = $baris;
                        } elseif ($nilai >= $batas) {
                            $kotak[$key]['sesuai'][] = $baris;
                        } else {
                            $kotak[$key]['belum'][] = $baris;
                        }
                    }
                }
            }

            foreach ($hitung as $key => $h) {
                $dinilai = $h['sesuai'] + $h['belum'];
                $tren[$key][$thn] = [
                    'sesuai'  => $h['sesuai'],
                    'dinilai' => $dinilai,
                    'rata'    => $dinilai > 0 ? round($h['jumlah'] / $dinilai, 2) : null,
                    'persen'  => $dinilai > 0 ? round($h['sesuai'] / $dinilai * 100) : null,
                ];
            }
        }

        // Urutan standar mengikuti urutan di template (Pendidikan, Penelitian, Pengabdian)
        uasort($meta, fn ($a, $b) => $a['urutan'] <=> $b['urutan']);

        foreach ($meta as $key => $m) {
            if (!isset($kotak[$key])) {
                $kotak[$key] = ['sesuai' => [], 'belum' => [], 'belumDinilai' => []];
            }
            usort($kotak[$key]['sesuai'], fn ($a, $b) => $b['nilai'] <=> $a['nilai']);
            usort($kotak[$key]['belum'],  fn ($a, $b) => $a['nilai'] <=> $b['nilai']);
        }

        // Tahun yang punya data penilaian (untuk grafik perbandingan), dari lama ke baru
        $tahunTren = [];
        foreach ($tren as $perTahunKey) {
            foreach ($perTahunKey as $thn => $r) {
                if ($r['dinilai'] > 0) {
                    $tahunTren[$thn] = true;
                }
            }
        }
        $tahunTren = array_keys($tahunTren);
        sort($tahunTren);

        // Tahun yang ditampilkan di grafik perbandingan: pilihan pengguna (centang tahun).
        // Bawaan saat halaman pertama dibuka: 3 tahun terbaru yang punya data penilaian.
        if ($request->has('g') || $request->has('bandingkan')) {
            $pilihan     = array_map('intval', (array) $request->input('bandingkan', []));
            $tahunGrafik = array_values(array_intersect($tahunTren, $pilihan));
        } else {
            $tahunGrafik = array_slice($tahunTren, -3);
        }

        return view('rekap.index', compact(
            'batas', 'daftarTahun', 'tahun', 'meta', 'kotak', 'tren', 'tahunTren', 'tahunGrafik', 'tanpaPertanyaan'
        ));
    }
}