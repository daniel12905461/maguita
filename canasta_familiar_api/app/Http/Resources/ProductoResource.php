<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Producto */
class ProductoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'codigo_producto' => $this->codigo_producto,
            'descripcion' => $this->descripcion,
            'imagen' => $this->imagen,
            'imagen_url' => $this->imagen ? Storage::disk('public')->url($this->imagen) : null,
            'categoria' => new CategoriaResource($this->whenLoaded('categoria')),
            'unidad_base' => new UnidadResource($this->whenLoaded('unidadBase')),
            'existencias' => $this->existencias,
            'existencias_minimas' => $this->existencias_minimas,
            'estado' => $this->estado,
            'activo' => $this->activo,
            'unidades' => ProductoUnidadResource::collection($this->whenLoaded('unidadesVenta')),
            'movimientos' => MovimientoInventarioResource::collection($this->whenLoaded('movimientos')),
            'creado_en' => $this->creado_en,
            'actualizado_en' => $this->actualizado_en,
        ];
    }
}
