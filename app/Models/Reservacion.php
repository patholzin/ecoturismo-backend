<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservacion extends Model
{
    use SoftDeletes;

    protected $table = 'reservaciones';

    const DELETED_AT = 'eliminado_at';

    protected $fillable = ['usuario_id', 'servicio_id', 'precio_pagado', 'metodo_pago', 'tarjeta_ultimos4', 'referencia_pago', 'referencia_efectivo', 'referencia_reembolso', 'motivo_cancelacion', 'estado', 'fecha_reservacion', 'numero_personas', 'pagado_at', 'confirmado_at', 'completado_at', 'cancelado_at'];

    protected function casts(): array
    {
        return ['precio_pagado' => 'decimal:2', 'fecha_reservacion' => 'date:Y-m-d', 'pagado_at' => 'datetime', 'confirmado_at' => 'datetime', 'completado_at' => 'datetime', 'cancelado_at' => 'datetime'];
    }

    public function servicio()
    {
        return $this->belongsTo(Servicio::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function resena()
    {
        return $this->hasOne(Resena::class);
    }
}
