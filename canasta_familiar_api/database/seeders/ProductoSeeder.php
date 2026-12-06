<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Proveedor;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Services\ServicioInventario;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $categoria = Categoria::where('nombre', 'Granos')->firstOrFail();
        $libra = Unidad::where('simbolo', 'lb')->firstOrFail();
        $kilogramo = Unidad::where('simbolo', 'kg')->firstOrFail();
        $arroba = Unidad::where('simbolo', 'arroba')->firstOrFail();
        $quintal = Unidad::where('simbolo', 'qq')->firstOrFail();
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $proveedor = Proveedor::where('nombre', 'Distribuidora La Esquina')->firstOrFail();

        $lenteja = $this->crearProducto(
            $categoria,
            $libra,
            'Lenteja',
            'LENTEJA-1',
            'Lenteja a granel',
            'productos/lenteja.jpg',
            20,
            [
                [$libra->id, 1, 2.50],
                [$kilogramo->id, 2.2046, 5.51],
                [$arroba->id, 25, 62.50],
                [$quintal->id, 100, 250.00],
            ],
        );

        if ($lenteja->movimientos()->doesntExist()) {
            app(ServicioInventario::class)->entrada(
                $lenteja,
                $quintal,
                2,
                $administrador,
                $proveedor->id,
                'FAC-001',
                'Compra inicial: 2 quintales convertidos a libras',
            );
        }

        $arroz = $this->crearProducto(
            $categoria,
            $libra,
            'Arroz',
            'ARROZ-1',
            'Arroz grano largo',
            'productos/arroz.jpg',
            20,
            [
                [$libra->id, 1, 3.20],
                [$kilogramo->id, 2.2046, 7.05],
                [$quintal->id, 100, 320.00],
            ],
        );

        if ($arroz->movimientos()->doesntExist()) {
            app(ServicioInventario::class)->entrada(
                $arroz,
                $libra,
                8,
                $administrador,
                $proveedor->id,
                'FAC-002',
                'Inicial',
            );
        }

        $this->crearProducto(
            $categoria,
            $libra,
            'Frijol',
            'FRIJOL-1',
            'Frijol negro a granel',
            'productos/frijol.jpg',
            10,
            [
                [$libra->id, 1, 4.00],
                [$kilogramo->id, 2.2046, 8.82],
                [$arroba->id, 25, 100.00],
            ],
        );
    }

    /** @param array<int, array{0: int, 1: float, 2: float}> $unidades */
    private function crearProducto(
        Categoria $categoria,
        Unidad $unidadBase,
        string $nombre,
        string $codigo,
        string $descripcion,
        string $imagen,
        float $existenciasMinimas,
        array $unidades,
    ): Producto {
        $producto = Producto::firstOrCreate(
            ['codigo_producto' => $codigo],
            [
                'categoria_id' => $categoria->id,
                'unidad_base_id' => $unidadBase->id,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'imagen' => $imagen,
                'existencias' => 0,
                'existencias_minimas' => $existenciasMinimas,
                'activo' => true,
            ],
        );

        foreach ($unidades as [$unidadId, $factor, $precio]) {
            ProductoUnidad::firstOrCreate(
                ['producto_id' => $producto->id, 'unidad_id' => $unidadId],
                ['factor' => $factor, 'precio' => $precio, 'activo' => true],
            );
        }

        return $producto;
    }
}
