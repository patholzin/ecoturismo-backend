<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $fillable = ['user_id', 'actor_id', 'tipo', 'titulo', 'mensaje', 'data', 'leida_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'leida_at' => 'datetime'];
    }
}
