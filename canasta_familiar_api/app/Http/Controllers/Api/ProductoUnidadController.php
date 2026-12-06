<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductoUnidadResource;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Unidad;
use App\Services\ServicioInventario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class ProductoUnidadController extends Controller
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    public function index(Producto $producto): AnonymousResourceCollection
    {
        return ProductoUnidadResource::collection(
            $producto->unidadesVenta()->with('unidad')->orderBy('id')->get(),
        );
    }

    public function store(Request $request, Producto $producto): JsonResponse
    {
        $datos = $request->validate([
            'unidad_id' => ['required', 'exists:unidades,id'],
            'factor' => ['required', 'numeric', 'gt:0'],
            'precio' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $unidad = Unidad::findOrFail($datos['unidad_id']);

        if ($unidad->tipo !== $producto->unidadBase->tipo) {
            throw ValidationException::withMessages([
                'unidad_id' => ['La unidad debe ser del mismo tipo que la unidad base.'],
            ]);
        }

        if (ProductoUnidad::where('producto_id', $producto->id)->where('unidad_id', $unidad->id)->exists()) {
            throw ValidationException::withMessages([
                'unidad_id' => ['Esta unidad ya está registrada para el producto.'],
            ]);
        }

        $productoUnidad = $producto->unidadesVenta()->create([
            'unidad_id' => $unidad->id,
            'factor' => $datos['factor'],
            'precio' => $datos['precio'],
            'activo' => $datos['activo'] ?? true,
        ]);

        return response()->json([
            'mensaje' => 'Unidad de venta registrada correctamente.',
            'unidad' => new ProductoUnidadResource($productoUnidad->load('unidad')),
        ], 201);
    }

    public function update(Request $request, ProductoUnidad $productoUnidad): JsonResponse
    {
        $datos = $request->validate([
            'factor' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'precio' => ['sometimes', 'required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $productoUnidad->update($datos);

        return response()->json([
            'mensaje' => 'Unidad de venta actualizada correctamente.',
            'unidad' => new ProductoUnidadResource($productoUnidad->load('unidad')),
        ]);
    }

    public function desactivar(ProductoUnidad $productoUnidad): JsonResponse
    {
        if ($productoUnidad->unidad_id === $productoUnidad->producto->unidad_base_id) {
            throw ValidationException::withMessages([
                'unidad_id' => ['La unidad base del producto no se puede desactivar.'],
            ]);
        }

        $productoUnidad->update(['activo' => false]);

        return response()->json([
            'mensaje' => 'Unidad de venta desactivada correctamente.',
            'unidad' => new ProductoUnidadResource($productoUnidad->load('unidad')),
        ]);
    }

    public function convertir(Request $request, Producto $producto): JsonResponse
    {
        $datos = $request->validate([
            'unidad_id' => ['required', 'exists:unidades,id'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $conversion = $this->inventario->previsualizar(
            $producto,
            Unidad::findOrFail($datos['unidad_id']),
            $datos['cantidad'],
            'entrada',
        );

        return response()->json($conversion);
    }
}
