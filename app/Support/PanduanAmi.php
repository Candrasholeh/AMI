<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Satu file Panduan AMI (PDF/Word/Excel/PowerPoint) yang bisa diganti admin dan diunduh auditor/auditi.
 * Disimpan di folder privat (storage/app/private/panduan); keterangan berkas ada di meta.json.
 * Tidak memakai database.
 */
class PanduanAmi
{
    public const FOLDER = 'panduan';
    public const META   = 'panduan/meta.json';

    /** Keterangan file saat ini, atau null bila belum ada. */
    public static function info(): ?array
    {
        if (!Storage::exists(self::META)) {
            return null;
        }

        $meta = json_decode(Storage::get(self::META), true);
        if (!is_array($meta) || empty($meta['berkas']) || !Storage::exists(self::FOLDER . '/' . $meta['berkas'])) {
            return null;
        }

        $ukuran = (int) ($meta['ukuran'] ?? Storage::size(self::FOLDER . '/' . $meta['berkas']));

        return [
            'berkas'      => $meta['berkas'],
            'nama'        => $meta['nama_asli'] ?? $meta['berkas'],
            'ekstensi'    => strtolower(pathinfo($meta['berkas'], PATHINFO_EXTENSION)),
            'ukuran'      => $ukuran,
            'ukuran_teks' => self::formatUkuran($ukuran),
            'diunggah'    => !empty($meta['diunggah_pada']) ? Carbon::parse($meta['diunggah_pada']) : null,
        ];
    }

    /** Menyimpan file baru dan menggantikan file lama (file lama dihapus setelah yang baru aman tersimpan). */
    public static function simpan(UploadedFile $file): void
    {
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $namaAsli = preg_replace('/[\x00-\x1F\x7F\/\\\\]/', '', $file->getClientOriginalName());
        $berkas   = 'panduan-ami-' . now()->format('YmdHis') . '.' . $ekstensi;

        $file->storeAs(self::FOLDER, $berkas);

        Storage::put(self::META, json_encode([
            'berkas'        => $berkas,
            'nama_asli'     => $namaAsli !== '' ? $namaAsli : 'Panduan AMI.' . $ekstensi,
            'ukuran'        => $file->getSize(),
            'diunggah_pada' => now()->toDateTimeString(),
        ], JSON_UNESCAPED_UNICODE));

        // Hapus file lama (semua selain yang baru dan meta.json)
        foreach (Storage::files(self::FOLDER) as $path) {
            $nama = basename($path);
            if ($nama !== $berkas && $nama !== 'meta.json') {
                Storage::delete($path);
            }
        }
    }

    public static function hapus(): void
    {
        Storage::deleteDirectory(self::FOLDER);
    }

    private static function formatUkuran(int $byte): string
    {
        if ($byte < 1024 * 1024) {
            return max(1, (int) round($byte / 1024)) . ' KB';
        }

        return number_format($byte / 1048576, 1, ',', '.') . ' MB';
    }
}