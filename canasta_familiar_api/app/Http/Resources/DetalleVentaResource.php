<?php

namespace App\Http\Resources;

use App\Models\DetalleVenta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DetalleVenta */
class DetalleVentaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'producto' => $this->whenLoaded('producto', fn () => [
                'id' => $this->producto->id,
                'nombre' => $this->producto->nombre,
                'codigo_producto' => $this->producto->codigo_producto,
            ]),
            'unidad' => new UnidadResource($this->whenLoaded('unidad')),
            'cantidad' => $this->cantidad,
            'precio_unitario' => $this->precio_unitario,
            'factor' => $this->factor,
            'subtotal' => $this->subtotal,
            'creado_en' => $this->creado_en,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
