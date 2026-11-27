<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditItem extends Model
{
    use HasFactory;

    protected $table = 'audit_items';
    protected $fillable = [
        'micro_id',
        'indikator',
        'dokumen_pendukung',
        'link_dokumen',
        'skor',
        'catatan',
        'urutan',
    ];

    public function micro()
    {
        return $this->belongsTo(AuditMicro::class, 'micro_id');
    }
}