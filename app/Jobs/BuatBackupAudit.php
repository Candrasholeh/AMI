<?php

namespace App\Jobs;

use App\Models\Audit;
use App\Services\AuditBackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BuatBackupAudit implements ShouldQueue
{
    use Queueable;

    public $timeout = 1800; // maksimal 30 menit
    public $tries = 1;

    public function __construct(
        public int $auditId,
        public int $userId,
        public string $namaFile,
    ) {}

    public static function kunci(int $userId): string
    {
        return "backup_audit:$userId";
    }

    public function handle(AuditBackupService $service): void
    {
        $audit = Audit::with('standars.macros.micros.items')->findOrFail($this->auditId);
        $path  = Storage::path('backup_audit/' . $this->namaFile);

        $hasil = $service->buat($audit, $path);

        if ($hasil['berhasil'] === 0) {
            @unlink($path);
        }

        $this->simpan([
            'status'   => 'selesai',
            'audit'    => $audit->nama_audit,
            'file'     => $hasil['berhasil'] ? $this->namaFile : null,
            'berhasil' => $hasil['berhasil'],
            'gagal'    => $hasil['gagal'],
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->simpan([
            'status' => 'error',
            'pesan'  => $e?->getMessage() ?? 'Proses terhenti.',
        ]);
    }

    private function simpan(array $data): void
    {
        $lama = Cache::get(self::kunci($this->userId), []);
        Cache::put(self::kunci($this->userId), array_merge($lama, $data), now()->addDay());
    }
}