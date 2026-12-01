<?php

namespace App\Http\Controllers\Api;

use App\Models\Resena;
use App\Models\Reservacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResenaController
{
    public function index(Request $r)
    {
        $d = $r->validate(['servicio_id' => 'nullable|integer']);

        return Resena::with('usuario:id,name', 'servicio:id,titulo')->when($d['servicio_id'] ?? null, fn ($q, $id) => $q->where('servicio_id', $id))->latest()->paginate(20);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['reservacion_id' => 'required|integer|exists:reservaciones,id', 'calificacion' => 'required|integer|min:1|max:5', 'comentario' => 'nullable|string|max:2000']);

        return DB::transaction(function () use ($r, $d) {
            $b = Reservacion::whereKey($d['reservacion_id'])->lockForUpdate()->firstOrFail();
            abort_unless($b->usuario_id === $r->user()->id, 403);
            abort_unless($b->estado === 'completado', 422, 'Puedes opinar después de completar tu visita.');
            abort_if(Resena::where('usuario_id', $r->user()->id)->where('servicio_id', $b->servicio_id)->exists(), 422, 'Ya calificaste este servicio.');

            return response()->json(Resena::create($d + ['usuario_id' => $r->user()->id, 'servicio_id' => $b->servicio_id]), 201);
        });
    }

    public function reporte()
    {
        return ['promedio' => round((float) Resena::avg('calificacion'), 2), 'total' => Resena::count(), 'distribucion' => Resena::select('calificacion', DB::raw('COUNT(*) as total'))->groupBy('calificacion')->get()];
    }
}
