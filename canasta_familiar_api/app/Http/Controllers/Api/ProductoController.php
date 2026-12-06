<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Unidad;
use App\Services\ServicioInventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $buscar = $request->query('buscar');
        $estado = $request->query('estado');

        $productos = Producto::query()
            ->with(['categoria', 'unidadBase', 'unidadesVenta.unidad'])
            ->when(is_string($buscar) && $buscar !== '', function ($consulta) use ($buscar): void {
                $consulta->where(function ($consulta) use ($buscar): void {
                    $consulta->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('codigo_producto', 'like', "%{$buscar}%");
                });
            })
            ->when($request->filled('categoria_id'), fn ($consulta) => $consulta->where('categoria_id', $request->integer('categoria_id')))
            ->when($request->has('activo'), fn ($consulta) => $consulta->where('activo', $request->boolean('activo')))
            ->when($estado === 'agotados', fn ($consulta) => $consulta->where('existencias', 0))
            ->when($estado === 'stock_bajo', fn ($consulta) => $consulta->where('existencias', '>', 0)->whereColumn('existencias', '<=', 'existencias_minimas'))
            ->when($estado === 'disponibles', fn ($consulta) => $consulta->whereColumn('existencias', '>', 'existencias_minimas'))
            ->orderBy('nombre')
            ->paginate((int) $request->query('por_pagina', 15));

        return ProductoResource::collection($productos);
    }

    public function show(Producto $producto): ProductoResource
    {
        $producto->load([
            'categoria',
            'unidadBase',
            'unidadesVenta.unidad',
            'movimientos' => fn ($consulta) => $consulta->with(['unidad', 'usuario', 'proveedor'])->latest('creado_en')->limit(10),
        ]);

        return new ProductoResource($producto);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'categoria_id' => ['required', 'exists:categorias,id'],
            'unidad_base_id' => ['required', 'exists:unidades,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'codigo_producto' => ['required', 'string', 'max:255', 'unique:productos,codigo_producto'],
            'descripcion' => ['nullable', 'string'],
            'imagen' => ['required', 'image', 'max:4096'],
            'existencias_iniciales' => ['sometimes', 'numeric', 'min:0'],
            'existencias_minimas' => ['sometimes', 'numeric', 'min:0'],
            'unidades' => ['required', 'array', 'min:1'],
            'unidades.*.unidad_id' => ['required', 'exists:unidades,id'],
            'unidades.*.factor' => ['required', 'numeric', 'gt:0'],
            'unidades.*.precio' => ['required', 'numeric', 'min:0'],
        ]);

        $unidadBase = Unidad::findOrFail($datos['unidad_base_id']);
        $this->validarUnidades($unidadBase, $datos['unidades']);

        $rutaImagen = $request->file('imagen')->store('productos', 'public');

        $producto = DB::transaction(function () use ($datos, $rutaImagen, $request): Producto {
            $producto = Producto::create([
                'categoria_id' => $datos['categoria_id'],
                'unidad_base_id' => $datos['unidad_base_id'],
                'nombre' => $datos['nombre'],
                'codigo_producto' => $datos['codigo_producto'],
                'descripcion' => $datos['descripcion'] ?? null,
                'imagen' => $rutaImagen,
                'existencias' => 0,
                'existencias_minimas' => $datos['existencias_minimas'] ?? 0,
                'activo' => true,
            ]);

            foreach ($datos['unidades'] as $unidad) {
                ProductoUnidad::create([
                    'producto_id' => $producto->id,
                    'unidad_id' => $unidad['unidad_id'],
                    'factor' => $unidad['factor'],
                    'precio' => $unidad['precio'],
                    'activo' => true,
                ]);
            }

            $inicial = (float) ($datos['existencias_iniciales'] ?? 0);

            if ($inicial > 0) {
                $this->inventario->entrada(
                    $producto,
                    Unidad::findOrFail($datos['unidad_base_id']),
                    $inicial,
                    $request->user(),
                    null,
                    null,
                    'Inicial',
                );
            }

            return $producto;
        });

        return response()->json([
            'mensaje' => 'Producto registrado correctamente.',
            'producto' => new ProductoResource($producto->load(['categoria', 'unidadBase', 'unidadesVenta.unidad'])),
        ], 201);
    }

    public function update(Request $request, Producto $producto): JsonResponse
    {
        $datos = $request->validate([
            'categoria_id' => ['sometimes', 'required', 'exists:categorias,id'],
            'nombre' => ['sometimes', 'required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'imagen' => ['sometimes', 'image', 'max:4096'],
            'existencias_minimas' => ['sometimes', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
            'unidad_base_id' => ['sometimes', 'required', 'exists:unidades,id'],
        ]);

        if (isset($datos['unidad_base_id']) && (int) $datos['unidad_base_id'] !== $producto->unidad_base_id) {
            $this->cambiarUnidadBase($producto, Unidad::findOrFail($datos['unidad_base_id']));
            unset($datos['unidad_base_id']);
        }

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }

            $datos['imagen'] = $request->file('imagen')->store('productos', 'public');
        }

        $producto->update($datos);

        return response()->json([
            'mensaje' => 'Producto actualizado correctamente.',
            'producto' => new ProductoResource($producto->load(['categoria', 'unidadBase', 'unidadesVenta.unidad'])),
        ]);
    }

    public function desactivar(Producto $producto): JsonResponse
    {
        $producto->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Producto desactivado correctamente.',
            'producto' => new ProductoResource($producto->load(['categoria', 'unidadBase', 'unidadesVenta.unidad'])),
        ]);
    }

    /** @param array<int, array{unidad_id: mixed, factor: mixed, precio: mixed}> $unidades */
    private function validarUnidades(Unidad $unidadBase, array $unidades): void
    {
        $ids = collect($unidades)->pluck('unidad_id')->map(fn ($id) => (int) $id);

        if ($ids->count() !== $ids->unique()->count()) {
            throw ValidationException::withMessages([
                'unidades' => ['No se puede repetir una unidad en el mismo producto.'],
            ]);
        }

        $unidadesDisponibles = Unidad::whereIn('id', $ids)->get()->keyBy('id');
        $tieneBase = false;

        foreach ($unidades as $unidad) {
            $unidadModelo = $unidadesDisponibles->get((int) $unidad['unidad_id']);

            if (! $unidadModelo || $unidadModelo->tipo !== $unidadBase->tipo) {
                throw ValidationException::withMessages([
                    'unidades' => ['Todas las unidades de venta deben ser del mismo tipo que la unidad base.'],
                ]);
            }

            if ($unidadModelo->id === $unidadBase->id) {
                if ((float) $unidad['factor'] !== 1.0) {
                    throw ValidationException::withMessages([
                        'unidades' => ['La unidad base debe tener factor 1.'],
                    ]);
                }

                $tieneBase = true;
            }
        }

        if (! $tieneBase) {
            throw ValidationException::withMessages([
                'unidades' => ['Debe incluir la unidad base con factor 1.'],
            ]);
        }
    }

    private function cambiarUnidadBase(Producto $producto, Unidad $nuevaBase): void
    {
        if ($producto->movimientos()->exists()) {
            throw ValidationException::withMessages([
                'unidad_base_id' => ['La unidad base no se puede cambiar porque el producto ya tiene movimientos.'],
            ]);
        }

        if (ProductoUnidad::where('producto_id', $producto->id)->where('unidad_id', $nuevaBase->id)->exists()) {
            throw ValidationException::withMessages([
                'unidad_base_id' => ['La nueva unidad base ya está registrada como unidad de venta.'],
            ]);
        }

        DB::transaction(function () use ($producto, $nuevaBase): void {
            $filaBase = ProductoUnidad::where('producto_id', $producto->id)
                ->where('unidad_id', $producto->unidad_base_id)
                ->firstOrFail();

            $filaBase->update(['unidad_id' => $nuevaBase->id, 'factor' => 1]);
            $producto->update(['unidad_base_id' => $nuevaBase->id]);
        });
    }
}
