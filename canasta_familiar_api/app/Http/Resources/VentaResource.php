<?php

namespace App\Http\Resources;

use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Venta */
class VentaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_comprobante' => $this->numero_comprobante,
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
            'usuario' => $this->whenLoaded('usuario', fn () => [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->nombre,
            ]),
            'metodo_pago' => $this->metodo_pago,
            'monto_recibido' => $this->monto_recibido,
            'vuelto' => $this->vuelto,
            'total' => $this->total,
            'estado' => $this->estado,
            'detalles' => DetalleVentaResource::collection($this->whenLoaded('detalles')),
            'movimientos' => MovimientoInventarioResource::collection($this->whenLoaded('movimientos')),
            'creado_en' => $this->creado_en,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
