<?php

namespace App\Http\Controllers\Api;

use App\Models\Servicio;
use Illuminate\Http\Request;

class ServicioController
{
    public function index(Request $r)
    {
        $data = $r->validate(['buscar' => 'nullable|string|max:100', 'categoria_id' => 'nullable|integer|exists:categorias,id', 'destacados' => 'nullable|boolean', 'page' => 'nullable|integer|min:1']);
        $q = Servicio::with('categoria')->withAvg('resenas', 'calificacion')->withCount('resenas');
        if ($r->boolean('destacados')) {
            $q->where('es_destacado', true);
        }
        if (! empty($data['buscar'])) {
            $q->where('titulo', 'like', '%'.$data['buscar'].'%');
        }
        if (! empty($data['categoria_id'])) {
            $q->where('categoria_id', $data['categoria_id']);
        }

        return $q->orderByDesc('es_destacado')->orderBy('id')->paginate(12);
    }

    public function show(Servicio $servicio)
    {
        return $servicio->load('categoria')->loadAvg('resenas', 'calificacion')->loadCount('resenas');
    }

    private function data(Request $r, bool $update = false)
    {
        $required = $update ? 'sometimes|required' : 'required';

        return $r->validate(['titulo' => "$required|string|max:150", 'categoria_id' => "$required|integer|exists:categorias,id", 'descripcion' => "$required|string|max:3000", 'detalles' => 'nullable|string|max:10000', 'incluye' => 'nullable|array|max:20', 'incluye.*' => 'string|max:150', 'duracion' => "$required|string|max:100", 'cupo' => "$required|integer|min:1|max:10000", 'precio' => "$required|numeric|min:0|max:999999.99", 'imagen' => 'nullable|url:http,https|max:2000', 'es_destacado' => 'sometimes|boolean', 'disponible' => 'sometimes|boolean']);
    }

    public function store(Request $r)
    {
        return response()->json(Servicio::create($this->data($r) + ['usuario_id' => $r->user()->id])->load('categoria'), 201);
    }

    public function update(Request $r, Servicio $servicio)
    {
        $servicio->update($this->data($r, true));

        return $servicio->load('categoria');
    }

    public function destroy(Servicio $servicio)
    {
        abort_if($servicio->reservaciones()->withTrashed()->exists(), 422, 'El servicio tiene reservaciones. Desactívalo para conservar el historial.');
        $servicio->delete();

        return response()->noContent();
    }
}
