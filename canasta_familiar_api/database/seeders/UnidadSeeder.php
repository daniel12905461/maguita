<?php

namespace Database\Seeders;

use App\Models\Unidad;
use Illuminate\Database\Seeder;

class UnidadSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Libra', 'lb', 'peso'],
            ['Kilogramo', 'kg', 'peso'],
            ['Arroba', 'arroba', 'peso'],
            ['Quintal', 'qq', 'peso'],
            ['Docena', 'docena', 'unidad'],
            ['Caja', 'caja', 'unidad'],
            ['Unidad', 'unidad', 'unidad'],
            ['Litro', 'litro', 'volumen'],
        ] as [$nombre, $simbolo, $tipo]) {
            Unidad::firstOrCreate(
                ['nombre' => $nombre],
                ['simbolo' => $simbolo, 'tipo' => $tipo, 'activo' => true],
            );
        }
    }
}
