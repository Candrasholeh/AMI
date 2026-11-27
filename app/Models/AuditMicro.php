<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditMicro extends Model
{
    use HasFactory;

    protected $table = 'audit_micros';
    protected $fillable = ['macro_id', 'title', 'urutan'];

    public function macro()
    {
        return $this->belongsTo(AuditMacro::class, 'macro_id');
    }

    public function items()
    {
        return $this->hasMany(AuditItem::class, 'micro_id')->orderBy('urutan', 'asc');
    }
}