<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ModuloInventarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('passport:keys', ['--force' => true]);
        $this->seed();
        Storage::fake('public');
    }

    public function test_registro_de_producto_crea_unidades_y_movimiento_inicial(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $libra = Unidad::where('simbolo', 'lb')->firstOrFail();
        $quintal = Unidad::where('simbolo', 'qq')->firstOrFail();
        $categoria = Categoria::where('nombre', 'Granos')->firstOrFail();

        Passport::actingAs($administrador);

        $respuesta = $this->postJson('/api/productos', [
            'categoria_id' => $categoria->id,
            'unidad_base_id' => $libra->id,
            'nombre' => 'Maíz',
            'codigo_producto' => 'MAIZ-1',
            'descripcion' => 'Maíz a granel',
            'imagen' => UploadedFile::fake()->image('maiz.jpg'),
            'existencias_iniciales' => 50,
            'existencias_minimas' => 10,
            'unidades' => [
                ['unidad_id' => $libra->id, 'factor' => 1, 'precio' => 2.75],
                ['unidad_id' => $quintal->id, 'factor' => 100, 'precio' => 275.00],
            ],
        ]);

        $respuesta->assertCreated()->assertJsonPath('producto.codigo_producto', 'MAIZ-1');

        $producto = Producto::where('codigo_producto', 'MAIZ-1')->firstOrFail();

        $this->assertEquals(50, (float) $producto->existencias);
        $this->assertDatabaseHas('producto_unidades', [
            'producto_id' => $producto->id,
            'unidad_id' => $quintal->id,
            'factor' => 100,
        ]);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'cantidad_unidad' => 50,
            'cantidad_base' => 50,
            'motivo' => 'Inicial',
        ]);
        Storage::disk('public')->assertExists($producto->imagen);
    }

    public function test_entrada_en_quintales_convierte_a_libras(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $quintal = Unidad::where('simbolo', 'qq')->firstOrFail();
        $existenciasAntes = (float) $producto->existencias;
        $existenciasDespues = $existenciasAntes + 200;

        Passport::actingAs($administrador);

        $this->postJson('/api/inventario/entrada', [
            'producto_id' => $producto->id,
            'unidad_id' => $quintal->id,
            'cantidad' => 2,
            'referencia_factura' => 'FAC-002',
            'motivo' => 'Compra',
        ])->assertCreated()
            ->assertJsonPath('movimiento.cantidad_base', '200.0000')
            ->assertJsonPath('movimiento.existencias_despues', number_format($existenciasDespues, 4, '.', ''));

        $this->assertEquals($existenciasDespues, (float) $producto->fresh()->existencias);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'cantidad_unidad' => 2,
            'cantidad_base' => 200,
            'referencia_factura' => 'FAC-002',
        ]);
    }

    public function test_ajuste_negativo_no_deja_existencias_negativas(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $existenciasAntes = (float) $producto->existencias;

        Passport::actingAs($administrador);

        $this->postJson('/api/inventario/ajuste', [
            'producto_id' => $producto->id,
            'cantidad' => -500,
            'motivo' => 'Conteo físico',
        ])->assertUnprocessable();

        $this->assertEquals($existenciasAntes, (float) $producto->fresh()->existencias);
        $this->assertDatabaseMissing('movimientos_inventario', [
            'producto_id' => $producto->id,
            'motivo' => 'Conteo físico',
        ]);
    }

    public function test_cliente_no_puede_registrar_entradas(): void
    {
        $cliente = Usuario::where('correo', 'cliente@caserita.com')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $libra = Unidad::where('simbolo', 'lb')->firstOrFail();

        Passport::actingAs($cliente);

        $this->postJson('/api/inventario/entrada', [
            'producto_id' => $producto->id,
            'unidad_id' => $libra->id,
            'cantidad' => 1,
        ])->assertForbidden();
    }

    public function test_cliente_puede_consultar_catalogo_y_unidades_de_venta(): void
    {
        $cliente = Usuario::where('correo', 'cliente@caserita.com')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();

        Passport::actingAs($cliente);

        $this->getJson('/api/productos?buscar=Lenteja')
            ->assertOk()
            ->assertJsonPath('data.0.codigo_producto', 'LENTEJA-1')
            ->assertJsonPath('data.0.unidades.0.precio', '2.50');

        $this->getJson("/api/productos/{$producto->id}/unidades")
            ->assertOk()
            ->assertJsonPath('0.unidad.simbolo', 'lb');
    }

    public function test_no_permite_unidad_de_otro_tipo_en_un_producto(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $libra = Unidad::where('simbolo', 'lb')->firstOrFail();
        $litro = Unidad::where('simbolo', 'litro')->firstOrFail();
        $categoria = Categoria::where('nombre', 'Granos')->firstOrFail();

        Passport::actingAs($administrador);

        $this->postJson('/api/productos', [
            'categoria_id' => $categoria->id,
            'unidad_base_id' => $libra->id,
            'nombre' => 'Aceite',
            'codigo_producto' => 'ACEITE-1',
            'imagen' => UploadedFile::fake()->image('aceite.jpg'),
            'existencias_minimas' => 1,
            'unidades' => [
                ['unidad_id' => $libra->id, 'factor' => 1, 'precio' => 10],
                ['unidad_id' => $litro->id, 'factor' => 1, 'precio' => 10],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('unidades');

        $this->assertDatabaseMissing('productos', ['codigo_producto' => 'ACEITE-1']);
    }
}
