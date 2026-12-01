<?php

namespace App\Http\Controllers\Api;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController
{
    public function index()
    {
        return Categoria::withCount('servicios')->orderBy('nombre')->get();
    }

    public function show(Categoria $categoria)
    {
        return $categoria->load('servicios');
    }

    private function data(Request $r, ?Categoria $categoria = null)
    {
        return $r->validate(['nombre' => ['required', 'string', 'max:100', Rule::unique('categorias')->ignore($categoria?->id)], 'descripcion' => 'nullable|string|max:2000']);
    }

    public function store(Request $r)
    {
        return response()->json(Categoria::create($this->data($r)), 201);
    }

    public function update(Request $r, Categoria $categoria)
    {
        $categoria->update($this->data($r, $categoria));

        return $categoria;
    }

    public function destroy(Categoria $categoria)
    {
        abort_if($categoria->servicios()->exists(), 422, 'La categoría tiene servicios asociados.');
        $categoria->delete();

        return response()->noContent();
    }
}
