<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    protected $fillable = ['usuario_id', 'categoria_id', 'titulo', 'descripcion', 'detalles', 'incluye', 'duracion', 'cupo', 'imagen', 'es_destacado', 'disponible', 'precio'];

    protected function casts(): array
    {
        return ['es_destacado' => 'boolean', 'disponible' => 'boolean', 'precio' => 'decimal:2', 'incluye' => 'array'];
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function comentarios()
    {
        return $this->hasMany(Comentario::class);
    }

    public function resenas()
    {
        return $this->hasMany(Resena::class);
    }

    public function reservaciones()
    {
        return $this->hasMany(Reservacion::class);
    }
}
