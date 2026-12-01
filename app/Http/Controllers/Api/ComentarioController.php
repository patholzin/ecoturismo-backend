<?php

namespace App\Http\Controllers\Api;

use App\Models\Comentario;
use Illuminate\Http\Request;

class ComentarioController
{
    public function index(Request $r)
    {
        $d = $r->validate(['servicio_id' => 'nullable|integer']);

        return Comentario::with('usuario:id,name')->when($d['servicio_id'] ?? null, fn ($q, $id) => $q->where('servicio_id', $id))->latest()->paginate(20);
    }

    public function show(Comentario $comentario)
    {
        return $comentario->load('usuario:id,name');
    }

    public function store(Request $r)
    {
        $d = $r->validate(['servicio_id' => 'required|integer|exists:servicios,id', 'contenido' => 'required|string|max:2000']);

        return response()->json(Comentario::create($d + ['usuario_id' => $r->user()->id])->load('usuario:id,name'), 201);
    }

    private function authorize(Request $r, Comentario $comentario)
    {
        abort_unless($r->user()->role === 'admin' || $comentario->usuario_id === $r->user()->id, 403);
    }

    public function update(Request $r, Comentario $comentario)
    {
        $this->authorize($r, $comentario);
        $comentario->update($r->validate(['contenido' => 'required|string|max:2000']));

        return $comentario;
    }

    public function destroy(Request $r, Comentario $comentario)
    {
        $this->authorize($r, $comentario);
        $comentario->delete();

        return response()->noContent();
    }
}
