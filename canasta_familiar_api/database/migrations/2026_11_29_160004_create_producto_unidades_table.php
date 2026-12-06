<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_unidades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('unidad_id')->constrained('unidades');
            $table->decimal('factor', 12, 4);
            $table->decimal('precio', 10, 2);
            $table->boolean('activo')->default(true);
            $table->timestamp('creado_en')->nullable();
            $table->timestamp('actualizado_en')->nullable();

            $table->unique(['producto_id', 'unidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_unidades');
    }
};
