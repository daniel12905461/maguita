<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClienteResource;
use App\Http\Resources\VentaResource;
use App\Models\Cliente;
use App\Models\Venta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClienteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');

        $clientes = Cliente::query()
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('nombres', 'like', "%{$buscar}%")
                        ->orWhere('apellido_paterno', 'like', "%{$buscar}%")
                        ->orWhere('apellido_materno', 'like', "%{$buscar}%")
                        ->orWhere('ci', 'like', "%{$buscar}%");
                });
            })
            ->when($request->has('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->orderBy('apellido_paterno')
            ->orderBy('nombres')
            ->paginate((int) $request->query('por_pagina', 15));

        return ClienteResource::collection($clientes);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombres' => ['required', 'string', 'max:255'],
            'apellido_paterno' => ['required', 'string', 'max:255'],
            'apellido_materno' => ['nullable', 'string', 'max:255'],
            'ci' => ['required', 'string', 'max:255', 'unique:clientes,ci'],
            'celular' => ['nullable', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'mensaje' => 'Cliente registrado correctamente.',
            'cliente' => new ClienteResource(Cliente::create($datos)),
        ], 201);
    }

    public function show(Cliente $cliente): ClienteResource
    {
        return new ClienteResource($cliente);
    }

    public function update(Request $request, Cliente $cliente): JsonResponse
    {
        $datos = $request->validate([
            'nombres' => ['sometimes', 'required', 'string', 'max:255'],
            'apellido_paterno' => ['sometimes', 'required', 'string', 'max:255'],
            'apellido_materno' => ['nullable', 'string', 'max:255'],
            'ci' => ['sometimes', 'required', 'string', 'max:255', "unique:clientes,ci,{$cliente->id}"],
            'celular' => ['nullable', 'string', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $cliente->update($datos);

        return response()->json([
            'mensaje' => 'Cliente actualizado correctamente.',
            'cliente' => new ClienteResource($cliente),
        ]);
    }

    public function desactivar(Cliente $cliente): JsonResponse
    {
        $cliente->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Cliente desactivado correctamente.',
            'cliente' => new ClienteResource($cliente),
        ]);
    }

    public function historial(Cliente $cliente): AnonymousResourceCollection
    {
        $ventas = Venta::where('cliente_id', $cliente->id)
            ->with(['cliente', 'usuario', 'detalles.producto', 'detalles.unidad'])
            ->latest('creado_en')
            ->paginate(15);

        return VentaResource::collection($ventas);
    }
}
