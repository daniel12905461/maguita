<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoriaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');

        $categorias = Categoria::query()
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where('nombre', 'like', "%{$buscar}%");
            })
            ->when($request->has('activo'), function ($consulta) use ($request): void {
                $consulta->where('activo', $request->boolean('activo'));
            })
            ->orderBy('nombre')
            ->paginate((int) $request->query('por_pagina', 15));

        return CategoriaResource::collection($categorias);
    }

    public function store(Request $request): CategoriaResource
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:categorias,nombre'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        return new CategoriaResource(Categoria::create($datos));
    }

    public function update(Request $request, Categoria $categoria): CategoriaResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255', "unique:categorias,nombre,{$categoria->id}"],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $categoria->update($datos);

        return new CategoriaResource($categoria);
    }

    public function desactivar(Categoria $categoria): JsonResponse
    {
        $categoria->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Categoría desactivada correctamente.',
            'categoria' => new CategoriaResource($categoria),
        ]);
    }
}
