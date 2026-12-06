<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioInventario
{
    public function entrada(
        Producto $producto,
        Unidad $unidad,
        float|int|string $cantidad,
        Usuario $usuario,
        ?int $proveedorId = null,
        ?string $referenciaFactura = null,
        ?string $motivo = null,
    ): MovimientoInventario {
        return $this->registrar(
            $producto->id,
            $unidad->id,
            abs((float) $cantidad),
            'entrada',
            $usuario->id,
            $proveedorId,
            $referenciaFactura,
            $motivo,
        );
    }

    public function ajuste(
        Producto $producto,
        float|int|string $cantidad,
        string $motivo,
        Usuario $usuario,
    ): MovimientoInventario {
        return $this->registrar(
            $producto->id,
            $producto->unidad_base_id,
            (float) $cantidad,
            'ajuste',
            $usuario->id,
            null,
            null,
            $motivo,
        );
    }

    public function salida(
        Producto $producto,
        Unidad $unidad,
        float|int|string $cantidad,
        Usuario $usuario,
        int $ventaId,
        ?float $factor = null,
    ): MovimientoInventario {
        return $this->registrar(
            $producto->id,
            $unidad->id,
            -abs((float) $cantidad),
            'salida',
            $usuario->id,
            null,
            null,
            'Salida por venta',
            $ventaId,
            $factor,
        );
    }

    public function anulacion(
        Producto $producto,
        Unidad $unidad,
        float|int|string $cantidad,
        Usuario $usuario,
        int $ventaId,
        ?float $factor = null,
    ): MovimientoInventario {
        return $this->registrar(
            $producto->id,
            $unidad->id,
            abs((float) $cantidad),
            'anulacion',
            $usuario->id,
            null,
            null,
            'Anulación de venta',
            $ventaId,
            $factor,
        );
    }

    /** @return array<string, float> */
    public function previsualizar(Producto $producto, Unidad $unidad, float|int|string $cantidad, string $tipo): array
    {
        $productoUnidad = ProductoUnidad::where('producto_id', $producto->id)
            ->where('unidad_id', $unidad->id)
            ->where('activo', true)
            ->first();

        if (! $productoUnidad) {
            throw ValidationException::withMessages([
                'unidad_id' => ['La unidad no está configurada para este producto.'],
            ]);
        }

        $cantidadUnidad = (float) $cantidad;
        $factor = (float) $productoUnidad->factor;
        $signo = $tipo === 'salida' ? -1 : 1;
        $cantidadBase = round($cantidadUnidad * $factor * $signo, 4);
        $antes = (float) $producto->existencias;

        return [
            'factor' => $factor,
            'cantidad_unidad' => $cantidadUnidad,
            'cantidad_base' => $cantidadBase,
            'existencias_antes' => $antes,
            'existencias_despues' => round($antes + $cantidadBase, 4),
        ];
    }

    private function registrar(
        int $productoId,
        int $unidadId,
        float $cantidadUnidad,
        string $tipo,
        int $usuarioId,
        ?int $proveedorId,
        ?string $referenciaFactura,
        ?string $motivo,
        ?int $ventaId = null,
        ?float $factor = null,
    ): MovimientoInventario {
        return DB::transaction(function () use (
            $productoId,
            $unidadId,
            $cantidadUnidad,
            $tipo,
            $usuarioId,
            $proveedorId,
            $referenciaFactura,
            $motivo,
            $ventaId,
            $factor,
        ): MovimientoInventario {
            $producto = Producto::whereKey($productoId)->lockForUpdate()->firstOrFail();
            $unidad = Unidad::findOrFail($unidadId);

            $productoUnidad = null;

            if ($factor === null) {
                $productoUnidad = ProductoUnidad::where('producto_id', $producto->id)
                    ->where('unidad_id', $unidad->id)
                    ->where('activo', true)
                    ->first();

                if (! $productoUnidad) {
                    throw ValidationException::withMessages([
                        'unidad_id' => ['La unidad no está configurada para este producto.'],
                    ]);
                }
            }

            if ($cantidadUnidad == 0) {
                throw ValidationException::withMessages([
                    'cantidad' => ['La cantidad no puede ser cero.'],
                ]);
            }

            if ($tipo === 'ajuste' && blank($motivo)) {
                throw ValidationException::withMessages([
                    'motivo' => ['El motivo es obligatorio en los ajustes.'],
                ]);
            }

            $factorAplicado = $factor ?? (float) $productoUnidad->factor;
            $cantidadBase = round($cantidadUnidad * $factorAplicado, 4);

            if (in_array($tipo, ['entrada', 'anulacion'], true) && $cantidadBase <= 0) {
                throw ValidationException::withMessages([
                    'cantidad' => ['La cantidad debe ser mayor que cero.'],
                ]);
            }

            if ($tipo === 'salida' && $cantidadBase >= 0) {
                throw ValidationException::withMessages([
                    'cantidad' => ['La salida debe disminuir las existencias.'],
                ]);
            }

            $existenciasAntes = (float) $producto->existencias;
            $existenciasDespues = round($existenciasAntes + $cantidadBase, 4);

            if ($existenciasDespues < 0) {
                throw ValidationException::withMessages([
                    'cantidad' => ['Las existencias no pueden ser negativas.'],
                ]);
            }

            $producto->update(['existencias' => $existenciasDespues]);

            return MovimientoInventario::create([
                'producto_id' => $producto->id,
                'usuario_id' => $usuarioId,
                'proveedor_id' => $proveedorId,
                'venta_id' => $ventaId,
                'unidad_id' => $unidad->id,
                'tipo' => $tipo,
                'cantidad_unidad' => round($tipo === 'ajuste' ? $cantidadUnidad : abs($cantidadUnidad), 4),
                'cantidad_base' => $cantidadBase,
                'existencias_antes' => $existenciasAntes,
                'existencias_despues' => $existenciasDespues,
                'motivo' => $motivo,
                'referencia_factura' => $referenciaFactura,
            ]);
        });
    }
}
