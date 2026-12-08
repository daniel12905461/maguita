<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ProductoUnidadController;
use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\RolController;
use App\Http\Controllers\Api\UnidadController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\VentaController;
use Illuminate\Support\Facades\Route;

Route::post('/registrar', [AuthController::class, 'registrar']);
Route::post('/iniciar-sesion', [AuthController::class, 'iniciarSesion']);

// Catálogo público (sin autenticación).
Route::get('/categorias', [CategoriaController::class, 'index']);
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/{producto}', [ProductoController::class, 'show']);
Route::get('/productos/{producto}/unidades', [ProductoUnidadController::class, 'index']);

Route::middleware('auth:api')->group(function (): void {
    Route::post('/cerrar-sesion', [AuthController::class, 'cerrarSesion']);
    Route::get('/me', [AuthController::class, 'yo']);

    Route::get('/unidades', [UnidadController::class, 'index']);

    Route::get('/clientes', [ClienteController::class, 'index']);
    Route::post('/clientes', [ClienteController::class, 'store']);
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show']);

    Route::get('/ventas', [VentaController::class, 'index']);
    Route::post('/ventas', [VentaController::class, 'store']);
    Route::get('/ventas/{venta}', [VentaController::class, 'show']);
    Route::patch('/ventas/{venta}/anular', [VentaController::class, 'anular']);

    Route::middleware('admin')->group(function (): void {
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show']);
        Route::patch('/usuarios/{usuario}', [UsuarioController::class, 'update']);
        Route::patch('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar']);
        Route::patch('/usuarios/{usuario}/rol', [UsuarioController::class, 'asignarRol']);

        Route::get('/roles', [RolController::class, 'index']);
        Route::post('/roles', [RolController::class, 'store']);
        Route::patch('/roles/{rol}', [RolController::class, 'update']);

        Route::patch('/clientes/{cliente}', [ClienteController::class, 'update']);
        Route::patch('/clientes/{cliente}/desactivar', [ClienteController::class, 'desactivar']);
        Route::get('/clientes/{cliente}/ventas', [ClienteController::class, 'historial']);

        Route::post('/categorias', [CategoriaController::class, 'store']);
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update']);
        Route::patch('/categorias/{categoria}/desactivar', [CategoriaController::class, 'desactivar']);

        Route::post('/unidades', [UnidadController::class, 'store']);
        Route::patch('/unidades/{unidad}', [UnidadController::class, 'update']);
        Route::patch('/unidades/{unidad}/desactivar', [UnidadController::class, 'desactivar']);

        Route::post('/productos', [ProductoController::class, 'store']);
        Route::patch('/productos/{producto}', [ProductoController::class, 'update']);
        Route::patch('/productos/{producto}/desactivar', [ProductoController::class, 'desactivar']);

        Route::post('/productos/{producto}/unidades', [ProductoUnidadController::class, 'store']);
        Route::post('/productos/{producto}/unidades/convertir', [ProductoUnidadController::class, 'convertir']);
        Route::patch('/unidades-venta/{productoUnidad}', [ProductoUnidadController::class, 'update']);
        Route::patch('/unidades-venta/{productoUnidad}/desactivar', [ProductoUnidadController::class, 'desactivar']);

        Route::get('/proveedores', [ProveedorController::class, 'index']);
        Route::post('/proveedores', [ProveedorController::class, 'store']);
        Route::patch('/proveedores/{proveedor}', [ProveedorController::class, 'update']);
        Route::patch('/proveedores/{proveedor}/desactivar', [ProveedorController::class, 'desactivar']);

        Route::get('/inventario', [InventarioController::class, 'index']);
        Route::post('/inventario/previsualizar', [InventarioController::class, 'previsualizar']);
        Route::post('/inventario/entrada', [InventarioController::class, 'entrada']);
        Route::post('/inventario/ajuste', [InventarioController::class, 'ajuste']);
    });
});
