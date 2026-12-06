<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UnidadResource;
use App\Models\Unidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UnidadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');

        $unidades = Unidad::query()
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('simbolo', 'like', "%{$buscar}%");
                });
            })
            ->when($request->filled('tipo'), fn ($consulta) => $consulta->where('tipo', $request->string('tipo')->toString()))
            ->when($request->has('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('nombre')
            ->paginate((int) $request->query('por_pagina', 15));

        return UnidadResource::collection($unidades);
    }

    public function store(Request $request): UnidadResource
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255', 'unique:unidades,nombre'],
            'simbolo' => ['required', 'string', 'max:50'],
            'tipo' => ['required', Rule::in(['peso', 'volumen', 'unidad'])],
            'activo' => ['sometimes', 'boolean'],
        ]);

        return new UnidadResource(Unidad::create($datos));
    }

    public function update(Request $request, Unidad $unidad): UnidadResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255', "unique:unidades,nombre,{$unidad->id}"],
            'simbolo' => ['sometimes', 'required', 'string', 'max:50'],
            'tipo' => ['sometimes', 'required', Rule::in(['peso', 'volumen', 'unidad'])],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $unidad->update($datos);

        return new UnidadResource($unidad);
    }

    public function desactivar(Unidad $unidad): JsonResponse
    {
        $unidad->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Unidad desactivada correctamente.',
            'unidad' => new UnidadResource($unidad),
        ]);
    }
}
