<?php

namespace App\Http\Controllers;

use App\Jobs\BuatBackupAudit;
use App\Models\Audit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuditBackupController extends Controller
{
    private const DIR = 'backup_audit';

    /** Tahap 1: masukkan proses backup ke antrean, halaman langsung merespons. */
    public function buat($id)
    {
        $this->pastikanAdmin();

        $audit = Audit::findOrFail($id);
        $kunci = BuatBackupAudit::kunci(Auth::id());
        $lama  = Cache::get($kunci);

        if (($lama['status'] ?? null) === 'proses' && $lama['mulai'] > now()->subMinutes(35)->timestamp) {
            return back()->with('error', 'Masih ada backup yang sedang diproses. Tunggu sampai selesai.');
        }

        Storage::makeDirectory(self::DIR);
        $this->bersihkanZipLama();

        $namaFile = 'Backup_' . Str::slug($audit->nama_audit, '_') . '_' . now()->format('Ymd_His') . '.zip';

        Cache::put($kunci, [
            'status' => 'proses',
            'audit'  => $audit->nama_audit,
            'mulai'  => now()->timestamp,
        ], now()->addDay());

        BuatBackupAudit::dispatch($audit->getKey(), Auth::id(), $namaFile);

        return back();
    }

    /** Tahap 2: unduh ZIP (dihapus dari server setelah terkirim). */
    public function unduh(string $file)
    {
        $this->pastikanAdmin();

        if (!preg_match('/^Backup_[A-Za-z0-9_\-]+\.zip$/', $file) || !Storage::exists(self::DIR . '/' . $file)) {
            return back()->with('error', 'Berkas backup tidak ditemukan atau sudah diunduh. Silakan buat ulang.');
        }

        return response()
            ->download(Storage::path(self::DIR . '/' . $file), $file)
            ->deleteFileAfterSend(true);
    }

    private function pastikanAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin', 403, 'Hanya admin yang dapat membuat backup.');
    }

    /** ZIP yang tidak pernah diunduh dibersihkan setelah 1 hari. */
    private function bersihkanZipLama(): void
    {
        foreach (Storage::files(self::DIR) as $f) {
            if (Storage::lastModified($f) < now()->subDay()->timestamp) {
                Storage::delete($f);
            }
        }
    }
}