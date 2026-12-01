<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = ['name', 'email', 'password', 'role', 'suspended_until', 'suspended_indefinitely', 'suspension_reason'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'suspended_until' => 'datetime', 'suspended_indefinitely' => 'boolean'];
    }

    public function isSuspended(): bool
    {
        return $this->suspended_indefinitely || ($this->suspended_until && $this->suspended_until->isFuture());
    }

    public function reservaciones()
    {
        return $this->hasMany(Reservacion::class, 'usuario_id');
    }

    public function favoritos()
    {
        return $this->hasMany(Favorito::class, 'usuario_id');
    }

    public function comentarios()
    {
        return $this->hasMany(Comentario::class, 'usuario_id');
    }

    public function resenas()
    {
        return $this->hasMany(Resena::class, 'usuario_id');
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class, 'user_id');
    }
}
