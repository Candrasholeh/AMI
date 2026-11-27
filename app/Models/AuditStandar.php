<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditStandar extends Model
{
    use HasFactory;

    protected $table = 'audit_standars';
    protected $fillable = ['audit_id', 'title', 'urutan', 'catatan'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id', 'id_audit');
    }

    public function macros()
    {
        return $this->hasMany(AuditMacro::class, 'standar_id')->orderBy('urutan', 'asc');
    }
}