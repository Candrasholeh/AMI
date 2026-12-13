<?php

namespace App\Services;

use App\Models\Audit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Mengunduh semua link Google Drive yang dikumpulkan auditi pada satu audit,
 * lalu mengemasnya ke dalam satu berkas ZIP. Link yang gagal dicatat dan tidak menghentikan proses.
 *
 * Struktur ZIP:
 *   <Nama Audit>/00_Dokumen_Umum/...
 *   <Nama Audit>/01. Standar/01. Bab/<file>
 *   <Nama Audit>/LAPORAN_UNDUHAN.txt
 */
class AuditBackupService
{
    private const API = 'https://www.googleapis.com/drive/v3';
    private const MAX_DEPTH = 6;      // kedalaman subfolder Drive
    private const MAX_FILES = 1500;   // batas pengaman jumlah file per backup

    private const EXPORT_MAP = [
        'application/vnd.google-apps.document'     => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', '.docx'],
        'application/vnd.google-apps.spreadsheet'  => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', '.xlsx'],
        'application/vnd.google-apps.presentation' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', '.pptx'],
        'application/vnd.google-apps.drawing'      => ['application/pdf', '.pdf'],
    ];

    private string $key;
    private array $gagal = [];
    private array $tempFiles = [];
    private array $usedNames = [];
    private int $berhasil = 0;

    public function __construct()
    {
        $this->key = (string) config('services.google_drive.key');
    }

    /**
     * @return array{berhasil:int, gagal:array<int,array{lokasi:string,link:string,alasan:string}>}
     */
    public function buat(Audit $audit, string $zipPath): array
    {
        if ($this->key === '') {
            throw new RuntimeException('API key Google Drive belum diatur (GOOGLE_DRIVE_API_KEY di .env).');
        }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif di server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas ZIP sementara.');
        }

        try {
            $root = $this->bersih($audit->nama_audit, 60);

            // Dokumen tingkat audit (surat & laporan)
            $umum = [
                'Surat Pemberitahuan' => $audit->link_surat_pemberitahuan,
                'Surat Tugas'         => $audit->link_surat_tugas,
                'Laporan Audit'       => $audit->link_laporan,
            ];
            foreach ($umum as $label => $url) {
                if ($url) {
                    $this->prosesLink($zip, "$root/00_Dokumen_Umum", $label, $url, 0);
                }
            }

            // Dokumen bukti per indikator
            foreach ($audit->standars->sortBy('urutan')->values() as $si => $standar) {
                $dirS = "$root/" . $this->nomor($si, $standar->title);

                foreach ($standar->macros->sortBy('urutan')->values() as $mi => $macro) {
                    // File langsung diletakkan di folder Bab (tanpa folder Sub Bab & Indikator)
                    $dirM = "$dirS/" . $this->nomor($mi, $macro->title);

                    foreach ($macro->micros->sortBy('urutan')->values() as $micro) {
                        foreach ($micro->items->sortBy('urutan')->values() as $item) {
                            $links = $this->ambilLink($item->link_dokumen);
                            if (empty($links)) {
                                continue;
                            }
                            // Lokasi lengkap tetap dipakai untuk LAPORAN_UNDUHAN.txt
                            $lokasi = "{$standar->title} > {$macro->title} > {$micro->title} > " . Str::limit($item->indikator, 80);

                            foreach ($links as $link) {
                                $this->prosesLink($zip, $dirM, $lokasi, $link, 0);
                            }
                        }
                    }
                }
            }

            $zip->addFromString("$root/LAPORAN_UNDUHAN.txt", $this->susunLaporan($audit));
            $zip->close();
        } catch (Throwable $e) {
            @$zip->close();
            $this->hapusTemp();
            @unlink($zipPath);
            throw $e;
        }

        $this->hapusTemp();

        return ['berhasil' => $this->berhasil, 'gagal' => $this->gagal];
    }

    /* ----------------------------------------------------------------- */

    private function prosesLink(ZipArchive $zip, string $dirZip, string $lokasi, string $url, int $depth): void
    {
        $id = $this->ambilIdDrive($url);
        if ($id === null) {
            $this->catatGagal($lokasi, $url, 'Bukan link Google Drive yang dikenali (link pendek/layanan lain tidak didukung).');
            return;
        }

        try {
            $meta = $this->ambilMeta($id, $lokasi, $url);
            if ($meta === null) {
                return;
            }
            $this->prosesObjek($zip, $dirZip, $lokasi, $url, $meta, $depth);
        } catch (Throwable $e) {
            $this->catatGagal($lokasi, $url, 'Kesalahan saat mengunduh: ' . Str::limit($e->getMessage(), 120));
        }
    }

    /** Memproses satu objek Drive: folder (rekursif) atau file. */
    private function prosesObjek(ZipArchive $zip, string $dirZip, string $lokasi, string $url, array $meta, int $depth): void
    {
        if ($this->berhasil >= self::MAX_FILES) {
            $this->catatGagal($lokasi, $url, 'Batas jumlah file per backup (' . self::MAX_FILES . ') tercapai.');
            return;
        }

        $mime = $meta['mimeType'] ?? '';

        if ($mime === 'application/vnd.google-apps.folder') {
            if ($depth >= self::MAX_DEPTH) {
                $this->catatGagal($lokasi, $url, 'Subfolder terlalu dalam, dilewati.');
                return;
            }
            $sub = $dirZip . '/' . $this->bersih($meta['name'] ?? 'folder', 40);
            $pageToken = null;
            $adaIsi = false;

            do {
                $resp = Http::timeout(60)->retry(2, 500, throw: false)->get(self::API . '/files', array_filter([
                    'q'                         => "'{$meta['id']}' in parents and trashed = false",
                    'fields'                    => 'nextPageToken, files(id,name,mimeType,size)',
                    'pageSize'                  => 200,
                    'pageToken'                 => $pageToken,
                    'supportsAllDrives'         => 'true',
                    'includeItemsFromAllDrives' => 'true',
                    'key'                       => $this->key,
                ]));

                if (!$resp->successful()) {
                    $this->catatGagal($lokasi, $url, 'Isi folder tidak bisa dibaca: ' . $this->alasanHttp($resp));
                    return;
                }

                foreach ($resp->json('files', []) as $child) {
                    $adaIsi = true;
                    try {
                        $this->prosesObjek($zip, $sub, $lokasi . ' > ' . ($child['name'] ?? ''), $url, $child, $depth + 1);
                    } catch (Throwable $e) {
                        $this->catatGagal($lokasi . ' > ' . ($child['name'] ?? ''), $url, 'Kesalahan: ' . Str::limit($e->getMessage(), 120));
                    }
                }
                $pageToken = $resp->json('nextPageToken');
            } while ($pageToken);

            if (!$adaIsi) {
                $this->catatGagal($lokasi, $url, 'Folder kosong.');
            }
            return;
        }

        $this->unduhFile($zip, $dirZip, $lokasi, $url, $meta);
    }

    private function unduhFile(ZipArchive $zip, string $dirZip, string $lokasi, string $url, array $meta): void
    {
        $mime = $meta['mimeType'] ?? '';
        $nama = $meta['name'] ?? ('file-' . $meta['id']);
        $params = ['supportsAllDrives' => 'true', 'key' => $this->key];

        if (str_starts_with($mime, 'application/vnd.google-apps.')) {
            if (!isset(self::EXPORT_MAP[$mime])) {
                $this->catatGagal($lokasi . " > $nama", $url, 'Tipe file Google ini tidak bisa diunduh (form/site/pintasan).');
                return;
            }
            [$exportMime, $ext] = self::EXPORT_MAP[$mime];
            $endpoint = self::API . "/files/{$meta['id']}/export";
            $params['mimeType'] = $exportMime;
            if (!str_ends_with(strtolower($nama), $ext)) {
                $nama .= $ext;
            }
        } else {
            $endpoint = self::API . "/files/{$meta['id']}";
            $params['alt'] = 'media';
        }

        $temp = tempnam(sys_get_temp_dir(), 'ami_');
        $resp = Http::timeout(900)->withOptions(['sink' => $temp])->get($endpoint, $params);

        if (!$resp->successful()) {
            $alasan = $this->alasanHttp($resp);
            @unlink($temp);
            $this->catatGagal($lokasi . " > $nama", $url, $alasan);
            return;
        }

        $namaZip = $this->namaUnik($dirZip, $this->bersih($nama, 100));
        $zip->addFile($temp, "$dirZip/$namaZip");
        $this->tempFiles[] = $temp;
        $this->berhasil++;
    }

    private function ambilMeta(string $id, string $lokasi, string $url): ?array
    {
        $resp = Http::timeout(30)->retry(2, 500, throw: false)->get(self::API . "/files/$id", [
            'fields'            => 'id,name,mimeType,size',
            'supportsAllDrives' => 'true',
            'key'               => $this->key,
        ]);

        if (!$resp->successful()) {
            $this->catatGagal($lokasi, $url, $this->alasanHttp($resp));
            return null;
        }

        return $resp->json();
    }

    private function alasanHttp($resp): string
    {
                \Illuminate\Support\Facades\Log::warning('Drive ditolak', [
            'status' => $resp->status(),
            'isi'    => Str::limit(strip_tags($resp->body()), 300),
        ]);
        
        $status = $resp->status();
        $reason = (string) ($resp->json('error.errors.0.reason') ?? '');

        if (in_array($reason, ['dailyLimitExceeded', 'rateLimitExceeded', 'userRateLimitExceeded', 'quotaExceeded'], true)) {
            return 'Kuota API Google habis, coba lagi beberapa saat.';
        }
        if ($reason === 'exportSizeLimitExceeded') {
            return 'Dokumen Google terlalu besar untuk diekspor (maks. 10 MB).';
        }
        if ($reason === 'downloadQuotaExceeded') {
            return 'Kuota unduhan file ini di Google sudah habis, coba lagi besok.';
        }

        return match (true) {
            $status === 404 => 'File/folder tidak ditemukan: kemungkinan sudah dihapus, atau tidak dibagikan ke "Siapa saja yang memiliki link".',
            $status === 403 => 'Akses ditolak: link terkunci (tidak dibagikan untuk umum).',
            $status === 401 => 'Akses tidak sah: link terkunci atau hanya untuk akun tertentu.',
            $status === 429 => 'Terlalu banyak permintaan ke Google, coba lagi beberapa saat.',
            $status >= 500  => 'Server Google sedang bermasalah (HTTP ' . $status . ').',
            default         => 'Gagal diunduh (HTTP ' . $status . ').',
        };
    }

    /* ----------------------------------------------------------------- */

    /** link_dokumen bisa berupa JSON array ("[...]") atau satu URL biasa. */
    private function ambilLink($raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(fn ($l) => is_string($l) ? trim($l) : '', $decoded)));
        }

        return [trim($raw)];
    }

    private function ambilIdDrive(string $url): ?string
    {
        $p    = parse_url(trim($url));
        $host = strtolower($p['host'] ?? '');
        if (!in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
            return null;
        }

        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);

        if (preg_match('#/folders/([\w-]+)#', $path, $m)) {
            return $m[1];
        }
        if (preg_match('#/d/([\w-]+)#', $path, $m)) {
            return $m[1];
        }
        if (!empty($q['id']) && is_string($q['id']) && preg_match('/^[\w-]+$/', $q['id'])) {
            return $q['id'];
        }

        return null;
    }

    private function nomor(int $index, string $judul, int $max = 35): string
    {
        return sprintf('%02d. %s', $index + 1, $this->bersih($judul, $max));
    }

    private function bersih(?string $teks, int $max = 50): string
    {
        $teks = preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]+/u', '-', (string) $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks);
        $teks = trim(mb_substr(trim($teks), 0, $max), " .-");

        return $teks !== '' ? $teks : 'tanpa-nama';
    }

    private function namaUnik(string $dir, string $nama): string
    {
        $kunci = strtolower($nama);
        if (!isset($this->usedNames[$dir][$kunci])) {
            $this->usedNames[$dir][$kunci] = true;
            return $nama;
        }

        $ext  = pathinfo($nama, PATHINFO_EXTENSION);
        $base = $ext !== '' ? substr($nama, 0, -(strlen($ext) + 1)) : $nama;
        for ($n = 2; ; $n++) {
            $baru = $base . " ($n)" . ($ext !== '' ? ".$ext" : '');
            if (!isset($this->usedNames[$dir][strtolower($baru)])) {
                $this->usedNames[$dir][strtolower($baru)] = true;
                return $baru;
            }
        }
    }

    private function catatGagal(string $lokasi, string $link, string $alasan): void
    {
        $this->gagal[] = ['lokasi' => $lokasi, 'link' => $link, 'alasan' => $alasan];
    }

    private function hapusTemp(): void
    {
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        $this->tempFiles = [];
    }

    private function susunLaporan(Audit $audit): string
    {
        $out  = "LAPORAN BACKUP LINK DOKUMEN AUDIT\n";
        $out .= "Audit     : {$audit->nama_audit}\n";
        $out .= 'Dibuat    : ' . now()->format('d M Y H:i') . "\n";
        $out .= "Berhasil  : {$this->berhasil} file\n";
        $out .= 'Gagal     : ' . count($this->gagal) . " link\n\n";

        if (empty($this->gagal)) {
            return $out . "Semua link berhasil diunduh.\n";
        }

        $out .= "DAFTAR LINK YANG TIDAK BISA DIUNDUH\n" . str_repeat('=', 40) . "\n";
        foreach ($this->gagal as $i => $g) {
            $out .= ($i + 1) . ". {$g['lokasi']}\n   Link  : {$g['link']}\n   Sebab : {$g['alasan']}\n\n";
        }

        return $out;
    }
}