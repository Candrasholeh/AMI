<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Audit extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_audit';

    protected $fillable = [
        'kode_audit',
        'nama_audit',
        'tanggal_mulai',
        'deadline_auditi',
        'deadline_auditor',
        'fakultas_id',
        'prodi_id',
        'auditor_id',
        'link_surat_pemberitahuan',
        'link_surat_tugas',
        'link_laporan',
        'laporan_diunggah_pada',
    ];

    protected $casts = [
        'tanggal_mulai'    => 'date',
        'deadline_auditi'  => 'date',
        'deadline_auditor' => 'date',
        'laporan_diunggah_pada' => 'datetime',
    ];

    public function fakultas()
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_id');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    public function auditor()
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function macros()
    {
        return $this->hasMany(AuditMacro::class, 'audit_id')->orderBy('urutan', 'asc');
    }

    public function standars()
    {
        return $this->hasMany(AuditStandar::class, 'audit_id')->orderBy('urutan', 'asc');
    }

    /*
    |--------------------------------------------------------------------------
    | Jadwal & penguncian
    |--------------------------------------------------------------------------
    | Auditi   : mengisi dari tanggal_mulai sampai deadline_auditi (hari tenggat masih terbuka).
    | Auditor  : menilai dari sehari setelah deadline_auditi sampai deadline_auditor.
    | Setelah tenggat lewat, audit tetap tampil tetapi terkunci (hanya bisa dilihat).
    */

    /** Tanggal mulai jendela kerja untuk role tertentu. */
    public function mulaiUntuk(string $role): ?Carbon
    {
        return $role === 'auditor'
            ? $this->deadline_auditi?->copy()->addDay()
            : $this->tanggal_mulai;
    }

    /** Tanggal tenggat jendela kerja untuk role tertentu. */
    public function batasUntuk(string $role): ?Carbon
    {
        return $role === 'auditor' ? $this->deadline_auditor : $this->deadline_auditi;
    }

    /** 'belum' = belum dibuka, 'buka' = boleh mengisi/menilai, 'terkunci' = tenggat sudah lewat. */
    public function faseUntuk(string $role): string
    {
        $today = now()->toDateString();
        $mulai = $this->mulaiUntuk($role);
        $batas = $this->batasUntuk($role);

        if ($mulai && $today < $mulai->toDateString()) {
            return 'belum';
        }
        if ($batas && $today > $batas->toDateString()) {
            return 'terkunci';
        }
        return 'buka';
    }

    public function bisaDiisiOleh(string $role): bool
    {
        return in_array($role, ['auditi', 'auditor'], true) && $this->faseUntuk($role) === 'buka';
    }

    /*
    |--------------------------------------------------------------------------
    | Tahap kegiatan (untuk dashboard & filter admin)
    |--------------------------------------------------------------------------
    | belum   : belum dimulai
    | auditi  : auditi sedang mengisi
    | auditor : auditor sedang menilai
    | selesai : seluruh tenggat sudah lewat; terkunci
    | Seluruh tahap ditentukan dari tanggal, tidak ada kolom status.
    */
    public const TAHAP_LABEL = [
        'belum'   => 'Belum dimulai',
        'auditi'  => 'Auditi mengisi',
        'auditor' => 'Auditor menilai',
        'selesai' => 'Selesai',
    ];

    public function tahapKey(): string
    {
        if ($this->faseUntuk('auditi') === 'belum') return 'belum';
        if ($this->faseUntuk('auditi') === 'buka')  return 'auditi';
        if ($this->faseUntuk('auditor') === 'buka') return 'auditor';
        return 'selesai';
    }

    public function tahapSaatIni(): string
    {
        return self::TAHAP_LABEL[$this->tahapKey()];
    }

    /** Sisa hari menuju tenggat untuk role (negatif = sudah lewat). */
    public function sisaHari(string $role): ?int
    {
        $batas = $this->batasUntuk($role);
        if (!$batas) return null;

        return (int) round(now()->startOfDay()->diffInDays($batas->copy()->startOfDay(), false));
    }

    /** Filter query berdasarkan tahap. Aturannya sama dengan tahapKey(). */
    public function scopeTahap($query, ?string $tahap)
    {
        $today = now()->toDateString();

        return match ($tahap) {
            'belum'   => $query->whereDate('tanggal_mulai', '>', $today),
            'auditi'  => $query->whereDate('tanggal_mulai', '<=', $today)
                               ->whereDate('deadline_auditi', '>=', $today),
            'auditor' => $query->whereDate('deadline_auditi', '<', $today)
                               ->whereDate('deadline_auditor', '>=', $today),
            'selesai' => $query->whereDate('deadline_auditor', '<', $today),
            default   => $query,
        };
    }
}