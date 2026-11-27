<?php

namespace App\Support;

/**
 * Struktur template pertanyaan:
 *   Standar (Tri Dharma) > Bab (macro) > Sub bab (micro) > Indikator (item)
 *
 * Draf/JSON lama (format 3 tingkat: daftar bab langsung) otomatis dibungkus
 * ke dalam satu standar "Standar Pendidikan".
 */
class QuestionTemplate
{
    public static function normalize($data): array
    {
        if (!is_array($data) || empty($data)) {
            return [];
        }

        $data  = array_values($data);
        $first = $data[0];

        // Format lama: elemen pertama adalah bab (punya 'micros', tanpa 'macros')
        if (is_array($first) && array_key_exists('micros', $first) && !array_key_exists('macros', $first)) {
            return [[
                'id'     => 'standar-1',
                'title'  => 'Standar Pendidikan',
                'macros' => $data,
            ]];
        }

        return array_map(function ($standar) {
            $standar = is_array($standar) ? $standar : [];
            $macros  = $standar['macros'] ?? [];
            $standar['macros'] = array_values(is_array($macros) ? $macros : []);
            return $standar;
        }, $data);
    }

    /** Kerangka awal: 3 standar x 3 bab (Luaran, Proses, Masukan). */
    public static function default(): array
    {
        $bab = fn (string $id, string $title) => [
            'id'     => $id,
            'title'  => $title,
            'micros' => [[
                'id'    => $id . '-sub-1',
                'title' => 'Sub Bab Baru',
                'items' => [[
                    'id'                => $id . '-item-1',
                    'indikator'         => '',
                    'dokumen_pendukung' => '',
                ]],
            ]],
        ];

        $standar = function (int $no, string $judul, string $nama) use ($bab) {
            return [
                'id'     => "standar-$no",
                'title'  => $judul,
                'macros' => [
                    $bab("bab-$no-1", "Standar Luaran $nama"),
                    $bab("bab-$no-2", "Standar Proses $nama"),
                    $bab("bab-$no-3", "Standar Masukan $nama"),
                ],
            ];
        };

        return [
            $standar(1, 'Standar Pendidikan', 'Pendidikan'),
            $standar(2, 'Standar Penelitian', 'Penelitian'),
            $standar(3, 'Standar Pengabdian kepada Masyarakat', 'Pengabdian kepada Masyarakat'),
        ];
    }
}