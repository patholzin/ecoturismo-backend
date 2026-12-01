<?php

namespace App\Http\Controllers\Api;

use App\Models\Favorito;
use Illuminate\Http\Request;

class FavoritoController
{
    public function index(Request $r)
    {
        return $r->user()->favoritos()->with('servicio.categoria')->latest()->get();
    }

    public function store(Request $r)
    {
        $d = $r->validate(['servicio_id' => 'required|integer|exists:servicios,id']);

        return response()->json(Favorito::firstOrCreate(['usuario_id' => $r->user()->id] + $d)->load('servicio.categoria'), 201);
    }

    public function show(Request $r, Favorito $favorito)
    {
        abort_unless($favorito->usuario_id === $r->user()->id, 403);

        return $favorito->load('servicio.categoria');
    }

    public function destroy(Request $r, Favorito $favorito)
    {
        abort_unless($favorito->usuario_id === $r->user()->id, 403);
        $favorito->delete();

        return response()->noContent();
    }
}
