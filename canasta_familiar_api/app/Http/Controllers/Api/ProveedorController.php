<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProveedorResource;
use App\Models\Proveedor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProveedorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');

        $proveedores = Proveedor::query()
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where('nombre', 'like', "%{$buscar}%");
            })
            ->when($request->has('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('nombre')
            ->paginate((int) $request->query('por_pagina', 15));

        return ProveedorResource::collection($proveedores);
    }

    public function store(Request $request): ProveedorResource
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'nombre_contacto' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        return new ProveedorResource(Proveedor::create($datos));
    }

    public function update(Request $request, Proveedor $proveedor): ProveedorResource
    {
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'nombre_contacto' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $proveedor->update($datos);

        return new ProveedorResource($proveedor);
    }

    public function desactivar(Proveedor $proveedor): JsonResponse
    {
        $proveedor->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Proveedor desactivado correctamente.',
            'proveedor' => new ProveedorResource($proveedor),
        ]);
    }
}
