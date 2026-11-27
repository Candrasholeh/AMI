<?php

namespace App\Support;

use App\Models\AuditStandar;

/**
 * Perhitungan nilai standar (sama dengan yang tampil di halaman detail audit & ekspor Word):
 *   nilai bab     = rata-rata skor semua indikator di bab itu
 *   nilai standar = rata-rata dari nilai bab (bab tanpa indikator tidak dihitung)
 */
class NilaiStandar
{
    /** Batas minimum nilai standar agar dinyatakan "sesuai". */
    public const BATAS_SESUAI = 3.00;

    /**
     * @return array{nilai: ?float, bab: array<int, array{title: string, nilai: float}>}
     */
    public static function hitung(AuditStandar $standar): array
    {
        $bab   = [];
        $rata2 = [];

        foreach ($standar->macros as $macro) {
            $total = 0;
            $jumlah = 0;

            foreach ($macro->micros as $micro) {
                foreach ($micro->items as $item) {
                    $total += (int) ($item->skor ?? 0);
                    $jumlah++;
                }
            }

            if ($jumlah > 0) {
                $rata = $total / $jumlah;
                $rata2[] = $rata;
                $bab[] = ['title' => (string) $macro->title, 'nilai' => round($rata, 2)];
            }
        }

        return [
            'nilai' => count($rata2) > 0 ? round(array_sum($rata2) / count($rata2), 2) : null,
            'bab'   => $bab,
        ];
    }
}