<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'categoria_id',
        'unidad_base_id',
        'nombre',
        'codigo_producto',
        'descripcion',
        'imagen',
        'existencias',
        'existencias_minimas',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'existencias' => 'decimal:4',
            'existencias_minimas' => 'decimal:4',
            'activo' => 'boolean',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    protected function estado(): Attribute
    {
        return Attribute::get(function (): string {
            if ((float) $this->existencias <= 0) {
                return 'agotado';
            }

            if ((float) $this->existencias <= (float) $this->existencias_minimas) {
                return 'stock_bajo';
            }

            return 'disponible';
        });
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function unidadBase(): BelongsTo
    {
        return $this->belongsTo(Unidad::class, 'unidad_base_id');
    }

    public function unidades(): BelongsToMany
    {
        return $this->belongsToMany(Unidad::class, 'producto_unidades', 'producto_id', 'unidad_id')
            ->withPivot(['factor', 'precio', 'activo', 'creado_en', 'actualizado_en'])
            ->withTimestamps('creado_en', 'actualizado_en');
    }

    public function unidadesVenta(): HasMany
    {
        return $this->hasMany(ProductoUnidad::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class);
    }
}
