<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias');
            $table->foreignId('unidad_base_id')->constrained('unidades');
            $table->string('nombre');
            $table->string('codigo_producto')->unique();
            $table->text('descripcion')->nullable();
            $table->string('imagen');
            $table->decimal('existencias', 12, 4)->default(0);
            $table->decimal('existencias_minimas', 12, 4)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
