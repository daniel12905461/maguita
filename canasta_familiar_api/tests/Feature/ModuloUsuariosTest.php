<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ModuloUsuariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('passport:keys', ['--force' => true]);
        $this->seed();
    }

    public function test_registro_publico_asigna_rol_cliente_y_devuelve_token(): void
    {
        $respuesta = $this->postJson('/api/registrar', [
            'nombre' => 'Nuevo Cliente',
            'correo' => 'nuevo@ejemplo.com',
            'contrasena' => 'password123',
            'contrasena_confirmation' => 'password123',
        ]);

        $respuesta->assertCreated()
            ->assertJsonPath('usuario.correo', 'nuevo@ejemplo.com')
            ->assertJsonPath('usuario.roles.0', 'cliente')
            ->assertJsonStructure(['token', 'token_type', 'usuario']);

        $usuario = Usuario::where('correo', 'nuevo@ejemplo.com')->firstOrFail();

        $this->assertTrue($usuario->tieneRol('cliente'));
        $this->assertFalse($usuario->tieneRol('administrador'));
    }

    public function test_inicio_sesion_devuelve_token(): void
    {
        $respuesta = $this->postJson('/api/iniciar-sesion', [
            'correo' => 'admin@caserita.com',
            'contrasena' => 'password',
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('usuario.correo', 'admin@caserita.com')
            ->assertJsonStructure(['token', 'token_type', 'usuario']);
    }

    public function test_cliente_no_puede_listar_usuarios(): void
    {
        $cliente = Usuario::where('correo', 'cliente@caserita.com')->firstOrFail();
        Passport::actingAs($cliente);

        $this->getJson('/api/usuarios')->assertForbidden();
    }

    public function test_administrador_puede_cambiar_el_rol_de_un_usuario(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $cliente = Usuario::where('correo', 'cliente@caserita.com')->firstOrFail();
        $rolVendedor = Rol::where('codigo', 'vendedor')->firstOrFail();

        Passport::actingAs($administrador);

        $this->patchJson("/api/usuarios/{$cliente->id}/rol", [
            'rol_id' => $rolVendedor->id,
        ])->assertOk()
            ->assertJsonPath('roles.0', 'vendedor');
    }
}
