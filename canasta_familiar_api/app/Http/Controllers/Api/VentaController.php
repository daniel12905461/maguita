<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VentaResource;
use App\Models\Cliente;
use App\Models\Venta;
use App\Services\ServicioVentas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class VentaController extends Controller
{
    public function __construct(private readonly ServicioVentas $ventas) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $usuario = $request->user();

        $consulta = Venta::query()
            ->with(['cliente', 'usuario', 'detalles.producto', 'detalles.unidad'])
            ->when(! $usuario->esAdministrador(), fn ($consulta) => $consulta->where('usuario_id', $usuario->id))
            ->when($request->filled('cliente_id'), fn ($consulta) => $consulta->where('cliente_id', $request->integer('cliente_id')))
            ->when($request->filled('usuario_id'), fn ($consulta) => $consulta->where('usuario_id', $request->integer('usuario_id')))
            ->when($request->filled('estado'), fn ($consulta) => $consulta->where('estado', $request->string('estado')->toString()))
            ->when($request->filled('metodo_pago'), fn ($consulta) => $consulta->where('metodo_pago', $request->string('metodo_pago')->toString()))
            ->when($request->filled('fecha_desde'), fn ($consulta) => $consulta->where('creado_en', '>=', $request->date('fecha_desde')->startOfDay()))
            ->when($request->filled('fecha_hasta'), fn ($consulta) => $consulta->where('creado_en', '<=', $request->date('fecha_hasta')->endOfDay()))
            ->latest('creado_en');

        return VentaResource::collection($consulta->paginate((int) $request->query('por_pagina', 15)));
    }

    public function show(Request $request, Venta $venta): VentaResource|JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario->esAdministrador() && $venta->usuario_id !== $usuario->id) {
            return response()->json([
                'mensaje' => 'No tienes permisos para ver esta venta.',
            ], 403);
        }

        return new VentaResource($venta->load([
            'cliente',
            'usuario',
            'detalles.producto',
            'detalles.unidad',
            'movimientos.unidad',
        ]));
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'metodo_pago' => ['required', Rule::in(['efectivo', 'qr'])],
            'monto_recibido' => ['nullable', 'numeric', 'min:0', 'required_if:metodo_pago,efectivo'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'exists:productos,id'],
            'items.*.unidad_id' => ['required', 'exists:unidades,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $venta = $this->ventas->registrar(
            Cliente::findOrFail($datos['cliente_id']),
            $request->user(),
            $datos['items'],
            $datos['metodo_pago'],
            isset($datos['monto_recibido']) ? (float) $datos['monto_recibido'] : null,
        );

        return response()->json([
            'mensaje' => 'Venta registrada correctamente.',
            'venta' => new VentaResource($venta),
        ], 201);
    }

    public function anular(Request $request, Venta $venta): JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario->esAdministrador() && $venta->usuario_id !== $usuario->id) {
            return response()->json([
                'mensaje' => 'No tienes permisos para anular esta venta.',
            ], 403);
        }

        $venta = $this->ventas->anular($venta, $usuario);

        return response()->json([
            'mensaje' => 'Venta anulada correctamente.',
            'venta' => new VentaResource($venta),
        ]);
    }
}
