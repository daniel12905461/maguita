<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Venta;
use App\Services\ServicioVentas;
use Illuminate\Database\Seeder;

class VentaSeeder extends Seeder
{
    public function run(): void
    {
        if (Venta::where('numero_comprobante', 'V-0001')->exists()) {
            return;
        }

        $cliente = Cliente::where('ci', '1234567')->firstOrFail();
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $arroba = Unidad::where('simbolo', 'arroba')->firstOrFail();

        app(ServicioVentas::class)->registrar(
            $cliente,
            $administrador,
            [
                [
                    'producto_id' => $producto->id,
                    'unidad_id' => $arroba->id,
                    'cantidad' => 1,
                ],
            ],
            'efectivo',
            100.00,
        );
    }
}
