<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServicioVentas
{
    public function __construct(private readonly ServicioInventario $inventario) {}

    /** @param array<int, array{producto_id: mixed, unidad_id: mixed, cantidad: mixed}> $items */
    public function registrar(
        Cliente $cliente,
        Usuario $usuario,
        array $items,
        string $metodoPago,
        ?float $montoRecibido,
    ): Venta {
        return DB::transaction(function () use ($cliente, $usuario, $items, $metodoPago, $montoRecibido): Venta {
            if (! in_array($metodoPago, ['efectivo', 'qr'], true)) {
                throw ValidationException::withMessages([
                    'metodo_pago' => ['El método de pago debe ser efectivo o qr.'],
                ]);
            }

            $venta = Venta::create([
                'cliente_id' => $cliente->id,
                'usuario_id' => $usuario->id,
                'numero_comprobante' => $this->siguienteNumero(),
                'metodo_pago' => $metodoPago,
                'monto_recibido' => null,
                'vuelto' => 0,
                'total' => 0,
                'estado' => 'completada',
            ]);

            $total = 0.0;

            foreach ($items as $item) {
                $producto = Producto::whereKey($item['producto_id'])->lockForUpdate()->firstOrFail();
                $unidad = Unidad::findOrFail($item['unidad_id']);

                $productoUnidad = ProductoUnidad::where('producto_id', $producto->id)
                    ->where('unidad_id', $unidad->id)
                    ->where('activo', true)
                    ->first();

                if (! $productoUnidad) {
                    throw ValidationException::withMessages([
                        'items' => ['Una de las unidades de venta no está disponible para el producto.'],
                    ]);
                }

                $cantidad = (float) $item['cantidad'];
                $factor = (float) $productoUnidad->factor;
                $precio = (float) $productoUnidad->precio;
                $subtotal = round($cantidad * $precio, 2);

                DetalleVenta::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $producto->id,
                    'unidad_id' => $unidad->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'factor' => $factor,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;

                $this->inventario->salida(
                    $producto,
                    $unidad,
                    $cantidad,
                    $usuario,
                    $venta->id,
                    $factor,
                );
            }

            $total = round($total, 2);

            if ($metodoPago === 'efectivo') {
                if ($montoRecibido === null || $montoRecibido < $total) {
                    throw ValidationException::withMessages([
                        'monto_recibido' => ['El monto recibido debe ser mayor o igual que el total.'],
                    ]);
                }

                $vuelto = round($montoRecibido - $total, 2);
            } else {
                $montoRecibido = $total;
                $vuelto = 0;
            }

            $venta->update([
                'total' => $total,
                'monto_recibido' => $montoRecibido,
                'vuelto' => $vuelto,
            ]);

            return $venta->load(['cliente', 'usuario', 'detalles.producto', 'detalles.unidad']);
        });
    }

    public function anular(Venta $venta, Usuario $usuario): Venta
    {
        return DB::transaction(function () use ($venta, $usuario): Venta {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->estado !== 'completada') {
                throw ValidationException::withMessages([
                    'venta' => ['La venta ya está anulada.'],
                ]);
            }

            foreach ($venta->detalles as $detalle) {
                $this->inventario->anulacion(
                    Producto::findOrFail($detalle->producto_id),
                    Unidad::findOrFail($detalle->unidad_id),
                    $detalle->cantidad,
                    $usuario,
                    $venta->id,
                    (float) $detalle->factor,
                );
            }

            $venta->update(['estado' => 'anulada']);

            return $venta->load(['cliente', 'usuario', 'detalles.producto', 'detalles.unidad']);
        });
    }

    private function siguienteNumero(): string
    {
        $ultimo = Venta::query()->lockForUpdate()->orderByDesc('id')->value('numero_comprobante');
        $siguiente = $ultimo ? (int) Str::after($ultimo, '-') + 1 : 1;

        return 'V-'.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }
}
