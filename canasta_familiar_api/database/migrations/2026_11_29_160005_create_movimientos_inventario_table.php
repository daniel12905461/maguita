<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores');
            $table->unsignedBigInteger('venta_id')->nullable()->index();
            $table->foreignId('unidad_id')->constrained('unidades');
            $table->string('tipo', 255)->index();
            $table->decimal('cantidad_unidad', 12, 4);
            $table->decimal('cantidad_base', 12, 4);
            $table->decimal('existencias_antes', 12, 4);
            $table->decimal('existencias_despues', 12, 4);
            $table->text('motivo')->nullable();
            $table->string('referencia_factura')->nullable();
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
