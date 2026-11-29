<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuentaSocial extends Model
{
    protected $table = 'cuentas_sociales';

    protected $fillable = ['usuario_id', 'proveedor', 'identificador'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}