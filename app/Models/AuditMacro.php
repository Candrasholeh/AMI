<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMacro extends Model
{
    use HasFactory;

    protected $table = 'audit_macros';
    protected $fillable = ['audit_id', 'standar_id', 'title', 'urutan'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id', 'id_audit');
    }

    public function standar()
    {
        return $this->belongsTo(AuditStandar::class, 'standar_id');
    }

    public function micros()
    {
        return $this->hasMany(AuditMicro::class, 'macro_id')->orderBy('urutan', 'asc');
    }
}