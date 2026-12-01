<?php

namespace App\Http\Controllers\Api;

use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController
{
    public function index(Request $r)
    {
        return $r->user()->notificaciones()->latest()->paginate(20);
    }

    public function marcarLeida(Request $r, Notificacion $notificacion)
    {
        abort_unless($notificacion->user_id === $r->user()->id, 403);
        $notificacion->update(['leida_at' => now()]);

        return $notificacion;
    }
}
