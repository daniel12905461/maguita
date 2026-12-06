<?php

namespace App\Http\Resources;

use App\Models\ProductoUnidad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductoUnidad */
class ProductoUnidadResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'producto_id' => $this->producto_id,
            'unidad' => new UnidadResource($this->whenLoaded('unidad')),
            'factor' => $this->factor,
            'precio' => $this->precio,
            'activo' => $this->activo,
            'creado_en' => $this->creado_en,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
