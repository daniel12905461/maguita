<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['Administrador', 'admin@caserita.com', 'administrador'],
            ['Vendedor', 'vendedor@caserita.com', 'vendedor'],
            ['Cliente', 'cliente@caserita.com', 'cliente'],
        ];

        foreach ($usuarios as [$nombre, $correo, $codigoRol]) {
            $usuario = Usuario::firstOrCreate(
                ['correo' => $correo],
                [
                    'nombre' => $nombre,
                    'contrasena' => 'password',
                    'correo_verificado_en' => now(),
                    'activo' => true,
                ],
            );

            $rol = Rol::where('codigo', $codigoRol)->firstOrFail();
            $ahora = now();
            $usuario->roles()->sync([
                $rol->id => [
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ],
            ]);
        }
    }
}
