<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Audit;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\AuditMacro;
use App\Models\AuditMicro;
use App\Models\AuditItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeding Data Fakultas & Prodi
        $fSaintek = Fakultas::create(['nama_fakultas' => 'Fakultas Sains & Teknologi']);
        $pTI = Prodi::create(['fakultas_id' => $fSaintek->id, 'nama_prodi' => 'S1 Teknik Informatika']);
        $pSI = Prodi::create(['fakultas_id' => $fSaintek->id, 'nama_prodi' => 'S1 Sistem Informasi']);

        $fFik = Fakultas::create(['nama_fakultas' => 'Fakultas Ilmu Kesehatan']);
        $pKep = Prodi::create(['fakultas_id' => $fFik->id, 'nama_prodi' => 'S1 Ilmu Keperawatan']);

        $fPusat = Fakultas::create(['nama_fakultas' => 'Unit Pusat']);
        $pLpm = Prodi::create(['fakultas_id' => $fPusat->id, 'nama_prodi' => 'Lembaga Penjaminan Mutu']);

        // Seeding User Accounts
        User::create([
            'nama'        => 'Administrator System',
            'username'    => 'admin',
            'password'    => Hash::make('admin'),
            'fakultas_id' => $fPusat->id,
            'prodi_id'    => $pLpm->id,
            'role'        => 'admin',
        ]);

        $userAuditor = User::create([
            'nama'        => 'Auditor Utama UNIPDU',
            'username'    => 'auditor',
            'password'    => Hash::make('auditor'),
            'fakultas_id' => $fPusat->id,
            'prodi_id'    => $pLpm->id,
            'role'        => 'auditor',
        ]);

        User::create([
            'nama'        => 'Auditi Kaprodi TI',
            'username'    => 'auditi',
            'password'    => Hash::make('auditi'),
            'fakultas_id' => $fSaintek->id,
            'prodi_id'    => $pTI->id,
            'role'        => 'auditi',
        ]);

        // Seeding Audit
        $audit = Audit::create([
            'kode_audit'       => 'audit-' . date('Ymd') . '-001',
            'nama_audit'       => 'Audit Mutu Internal Ganjil 2026/2027',
            'tanggal_mulai'    => now()->subDays(3)->toDateString(),
            'deadline_auditi'  => now()->addDays(14)->toDateString(),
            'deadline_auditor' => now()->addDays(21)->toDateString(),
            'fakultas_id'      => $fSaintek->id,
            'prodi_id'         => $pTI->id,
            'auditor_id'       => $userAuditor->id,
            'status'           => 'Proses',
        ]);

        // Seeding Macro, Micro, & Items
        $macro = AuditMacro::create([
            'audit_id' => $audit->id_audit,
            'title'    => '1. TATA KELOLA DAN KEPEMIMPINAN',
            'urutan'   => 1,
        ]);

        $micro = AuditMicro::create([
            'macro_id' => $macro->id,
            'title'    => '1.1 Struktur Organisasi & Prosedur Kerja',
            'urutan'   => 1,
        ]);

        AuditItem::create([
            'micro_id'          => $micro->id,
            'indikator'         => 'Ketersediaan Dokumen SOP Operasional Akademik dan Legalitas Kepemimpinan',
            'dokumen_pendukung' => 'SK Dekan No. 102/2025 & SOP Akademik',
            'link_dokumen'      => 'https://drive.google.com/file/d/sample-sop-123',
            'skor'              => 4,
            'catatan'           => 'Dokumen SOP lengkap dan telah dipublikasikan.',
            'urutan'            => 1,
        ]);
    }
}