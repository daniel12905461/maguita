<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table): void {
            $table->foreign('venta_id')->references('id')->on('ventas');
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table): void {
            $table->dropForeign(['venta_id']);
        });
    }
};
