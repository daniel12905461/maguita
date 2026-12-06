<?php

namespace Database\Seeders;

use App\Models\Proveedor;
use Illuminate\Database\Seeder;

class ProveedorSeeder extends Seeder
{
    public function run(): void
    {
        Proveedor::firstOrCreate(
            ['nombre' => 'Distribuidora La Esquina'],
            [
                'nombre_contacto' => 'Juan Pérez',
                'telefono' => '70000000',
                'correo' => 'contacto@ejemplo.com',
                'direccion' => 'Av. Principal 123',
                'activo' => true,
            ],
        );
    }
}
