<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    use HasFactory;

    protected $table = 'movimientos_inventario';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'producto_id',
        'usuario_id',
        'proveedor_id',
        'venta_id',
        'unidad_id',
        'tipo',
        'cantidad_unidad',
        'cantidad_base',
        'existencias_antes',
        'existencias_despues',
        'motivo',
        'referencia_factura',
    ];

    protected function casts(): array
    {
        return [
            'venta_id' => 'integer',
            'cantidad_unidad' => 'decimal:4',
            'cantidad_base' => 'decimal:4',
            'existencias_antes' => 'decimal:4',
            'existencias_despues' => 'decimal:4',
            'creado_en' => 'datetime',
            'actualizado_en' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class);
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class);
    }
}
