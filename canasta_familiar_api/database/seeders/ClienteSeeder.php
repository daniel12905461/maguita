<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        Cliente::firstOrCreate(
            ['ci' => '1234567'],
            [
                'nombres' => 'María',
                'apellido_paterno' => 'Pérez',
                'apellido_materno' => 'Gómez',
                'celular' => '70000000',
                'correo' => 'maria@ejemplo.com',
                'direccion' => 'Av. Principal 456',
                'activo' => true,
            ],
        );
    }
}
