<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Granos', 'Lentejas, frijol, arroz y cereales'],
            ['Verduras y frutas', 'Productos frescos'],
            ['Lácteos', 'Leche, queso y yogur'],
            ['Bebidas', 'Bebidas en general'],
        ] as [$nombre, $descripcion]) {
            Categoria::firstOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion, 'activo' => true],
            );
        }
    }
}
