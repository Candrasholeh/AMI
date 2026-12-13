<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Services\AuditBackupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AuditBackupController extends Controller
{
    private const DIR = 'backup_audit';

    /** Tahap 1: kumpulkan semua link audit, unduh, dan kemas jadi ZIP. */
    public function buat($id, AuditBackupService $service)
    {
        $this->pastikanAdmin();

        $audit = Audit::with('standars.macros.micros.items')->findOrFail($id);

        set_time_limit(0);
        ignore_user_abort(true);

        Storage::makeDirectory(self::DIR);
        $this->bersihkanZipLama();

        $namaFile = 'Backup_' . Str::slug($audit->nama_audit, '_') . '_' . now()->format('Ymd_His') . '.zip';
        $path     = Storage::path(self::DIR . '/' . $namaFile);

        try {
            $hasil = $service->buat($audit, $path);
        } catch (Throwable $e) {
            report($e);
            return back()->with('error', 'Backup gagal dibuat: ' . $e->getMessage());
        }

        if ($hasil['berhasil'] === 0) {
            @unlink($path);
            return back()
                ->with('error', 'Tidak ada file yang berhasil diunduh untuk audit ini.')
                ->with('backup', ['file' => null, 'audit' => $audit->nama_audit, 'berhasil' => 0, 'gagal' => $hasil['gagal']]);
        }

        return back()->with('backup', [
            'file'     => $namaFile,
            'audit'    => $audit->nama_audit,
            'berhasil' => $hasil['berhasil'],
            'gagal'    => $hasil['gagal'],
        ]);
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