<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovimientoInventarioResource;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Unidad;
use App\Services\ServicioInventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InventarioController extends Controller
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $movimientos = MovimientoInventario::query()
            ->with(['producto', 'usuario', 'proveedor', 'unidad'])
            ->when($request->filled('producto_id'), fn ($consulta) => $consulta->where('producto_id', $request->integer('producto_id')))
            ->when($request->filled('unidad_id'), fn ($consulta) => $consulta->where('unidad_id', $request->integer('unidad_id')))
            ->when($request->filled('tipo'), fn ($consulta) => $consulta->where('tipo', $request->string('tipo')->toString()))
            ->when($request->filled('proveedor_id'), fn ($consulta) => $consulta->where('proveedor_id', $request->integer('proveedor_id')))
            ->when($request->filled('venta_id'), fn ($consulta) => $consulta->where('venta_id', $request->integer('venta_id')))
            ->when($request->filled('fecha_desde'), fn ($consulta) => $consulta->where('creado_en', '>=', $request->date('fecha_desde')->startOfDay()))
            ->when($request->filled('fecha_hasta'), fn ($consulta) => $consulta->where('creado_en', '<=', $request->date('fecha_hasta')->endOfDay()))
            ->latest('creado_en')
            ->paginate((int) $request->query('por_pagina', 15));

        return MovimientoInventarioResource::collection($movimientos);
    }

    public function previsualizar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'unidad_id' => ['required', 'exists:unidades,id'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'tipo' => ['required', Rule::in(['entrada', 'salida'])],
        ]);

        return response()->json($this->inventario->previsualizar(
            Producto::findOrFail($datos['producto_id']),
            Unidad::findOrFail($datos['unidad_id']),
            $datos['cantidad'],
            $datos['tipo'],
        ));
    }

    public function entrada(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'unidad_id' => ['required', 'exists:unidades,id'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'proveedor_id' => ['nullable', 'exists:proveedores,id'],
            'referencia_factura' => ['nullable', 'string', 'max:255'],
            'motivo' => ['nullable', 'string'],
        ]);

        $movimiento = $this->inventario->entrada(
            Producto::findOrFail($datos['producto_id']),
            Unidad::findOrFail($datos['unidad_id']),
            $datos['cantidad'],
            $request->user(),
            $datos['proveedor_id'] ?? null,
            $datos['referencia_factura'] ?? null,
            $datos['motivo'] ?? null,
        );

        return response()->json([
            'mensaje' => 'Ingreso registrado correctamente.',
            'movimiento' => new MovimientoInventarioResource($movimiento->load(['producto', 'usuario', 'proveedor', 'unidad'])),
        ], 201);
    }

    public function ajuste(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'producto_id' => ['required', 'exists:productos,id'],
            'cantidad' => ['required', 'numeric'],
            'motivo' => ['required', 'string'],
        ]);

        $movimiento = $this->inventario->ajuste(
            Producto::findOrFail($datos['producto_id']),
            $datos['cantidad'],
            $datos['motivo'],
            $request->user(),
        );

        return response()->json([
            'mensaje' => 'Ajuste registrado correctamente.',
            'movimiento' => new MovimientoInventarioResource($movimiento->load(['producto', 'usuario', 'proveedor', 'unidad'])),
        ], 201);
    }
}
