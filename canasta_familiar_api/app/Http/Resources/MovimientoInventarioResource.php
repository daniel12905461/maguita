<?php

namespace App\Http\Resources;

use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MovimientoInventario */
class MovimientoInventarioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'producto' => $this->whenLoaded('producto', fn () => [
                'id' => $this->producto->id,
                'nombre' => $this->producto->nombre,
            ]),
            'usuario' => $this->whenLoaded('usuario', fn () => [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->nombre,
            ]),
            'proveedor' => $this->whenLoaded('proveedor', fn () => [
                'id' => $this->proveedor->id,
                'nombre' => $this->proveedor->nombre,
            ]),
            'unidad' => new UnidadResource($this->whenLoaded('unidad')),
            'venta_id' => $this->venta_id,
            'tipo' => $this->tipo,
            'cantidad_unidad' => $this->cantidad_unidad,
            'cantidad_base' => $this->cantidad_base,
            'existencias_antes' => $this->existencias_antes,
            'existencias_despues' => $this->existencias_despues,
            'motivo' => $this->motivo,
            'referencia_factura' => $this->referencia_factura,
            'creado_en' => $this->creado_en,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
