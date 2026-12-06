<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ModuloVentasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('passport:keys', ['--force' => true]);
        $this->seed();
    }

    public function test_venta_en_efectivo_calcula_vuelto_y_descuenta_existencias(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $cliente = Cliente::where('ci', '1234567')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $arroba = Unidad::where('simbolo', 'arroba')->firstOrFail();

        Passport::actingAs($administrador);

        $respuesta = $this->postJson('/api/ventas', [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'efectivo',
            'monto_recibido' => 100,
            'items' => [
                ['producto_id' => $producto->id, 'unidad_id' => $arroba->id, 'cantidad' => 1],
            ],
        ]);

        $respuesta->assertCreated()
            ->assertJsonPath('venta.numero_comprobante', 'V-0002')
            ->assertJsonPath('venta.total', '62.50')
            ->assertJsonPath('venta.vuelto', '37.50')
            ->assertJsonPath('venta.estado', 'completada')
            ->assertJsonPath('venta.detalles.0.precio_unitario', '62.50')
            ->assertJsonPath('venta.detalles.0.factor', '25.0000');

        $this->assertEquals(150, (float) $producto->fresh()->existencias);
        $this->assertDatabaseHas('movimientos_inventario', [
            'tipo' => 'salida',
            'producto_id' => $producto->id,
            'cantidad_base' => -25,
            'venta_id' => Venta::where('numero_comprobante', 'V-0002')->value('id'),
        ]);
    }

    public function test_venta_qr_registra_monto_recibido_igual_al_total_y_vuelto_cero(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $cliente = Cliente::where('ci', '1234567')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $arroba = Unidad::where('simbolo', 'arroba')->firstOrFail();

        Passport::actingAs($administrador);

        $this->postJson('/api/ventas', [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'qr',
            'monto_recibido' => 999,
            'items' => [
                ['producto_id' => $producto->id, 'unidad_id' => $arroba->id, 'cantidad' => 1],
            ],
        ])->assertCreated()
            ->assertJsonPath('venta.monto_recibido', '62.50')
            ->assertJsonPath('venta.vuelto', '0.00');
    }

    public function test_venta_no_se_confirma_si_no_hay_existencias(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $cliente = Cliente::where('ci', '1234567')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'FRIJOL-1')->firstOrFail();
        $libra = Unidad::where('simbolo', 'lb')->firstOrFail();

        Passport::actingAs($administrador);

        $this->postJson('/api/ventas', [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'qr',
            'items' => [
                ['producto_id' => $producto->id, 'unidad_id' => $libra->id, 'cantidad' => 1],
            ],
        ])->assertUnprocessable();

        $this->assertEquals(0, (float) $producto->fresh()->existencias);
        $this->assertDatabaseCount('ventas', 1);
    }

    public function test_anulacion_devuelve_existencias_y_no_permite_anular_dos_veces(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $venta = Venta::where('numero_comprobante', 'V-0001')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();

        Passport::actingAs($administrador);

        $this->patchJson("/api/ventas/{$venta->id}/anular")
            ->assertOk()
            ->assertJsonPath('venta.estado', 'anulada');

        $this->assertEquals(200, (float) $producto->fresh()->existencias);
        $this->assertDatabaseHas('movimientos_inventario', [
            'tipo' => 'anulacion',
            'venta_id' => $venta->id,
            'cantidad_base' => 25,
        ]);

        $this->patchJson("/api/ventas/{$venta->id}/anular")->assertUnprocessable();
    }

    public function test_cliente_no_puede_ver_la_venta_de_otro_usuario(): void
    {
        $clienteUsuario = Usuario::where('correo', 'cliente@caserita.com')->firstOrFail();
        $venta = Venta::where('numero_comprobante', 'V-0001')->firstOrFail();

        Passport::actingAs($clienteUsuario);

        $this->getJson("/api/ventas/{$venta->id}")->assertForbidden();
    }

    public function test_cambiar_precio_no_modifica_el_historial_de_la_venta(): void
    {
        $administrador = Usuario::where('correo', 'admin@caserita.com')->firstOrFail();
        $cliente = Cliente::where('ci', '1234567')->firstOrFail();
        $producto = Producto::where('codigo_producto', 'LENTEJA-1')->firstOrFail();
        $arroba = Unidad::where('simbolo', 'arroba')->firstOrFail();

        Passport::actingAs($administrador);

        $this->postJson('/api/ventas', [
            'cliente_id' => $cliente->id,
            'metodo_pago' => 'qr',
            'items' => [
                ['producto_id' => $producto->id, 'unidad_id' => $arroba->id, 'cantidad' => 1],
            ],
        ])->assertCreated();

        $productoUnidad = ProductoUnidad::where('producto_id', $producto->id)
            ->where('unidad_id', $arroba->id)
            ->firstOrFail();

        $this->patchJson("/api/unidades-venta/{$productoUnidad->id}", [
            'precio' => 999.00,
        ])->assertOk();

        $venta = Venta::where('numero_comprobante', 'V-0002')->firstOrFail();

        $this->getJson("/api/ventas/{$venta->id}")
            ->assertOk()
            ->assertJsonPath('total', '62.50')
            ->assertJsonPath('detalles.0.precio_unitario', '62.50');

        $this->assertEquals(1, MovimientoInventario::where('venta_id', $venta->id)->where('tipo', 'salida')->count());
    }
}
