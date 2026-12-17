<?php

namespace Tests\Feature;

use App\Models\UsuarioLegacy;
use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Validación de rutas, sesión y formulario de traslados. El servicio se simula: nada se graba.
 */
class TrasladoValidacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->autenticarConCategoria(UsuarioLegacy::CATEGORIA_ADMIN);
    }
    public function test_la_pantalla_se_muestra(): void
    {
        $this->get('/traslados')
            ->assertOk()
            ->assertSee('Traslados entre almacenes')
            ->assertSee('Origen')
            ->assertSee('Destino')
            ->assertSee('Stock actual')
            ->assertSee('Fecha')
            ->assertSee('Trasladar')
            ->assertSee('cuenta_origen')
            ->assertSee('cuenta_destino')
            ->assertSee('cantidad_origen')
            ->assertSee('cantidad_destino')
            ->assertSee('/productos/buscar')
            ->assertDontSee('>UND<', false);
    }

    public function test_requiere_sesion(): void
    {
        $this->app['auth']->logout();

        $this->get('/traslados')->assertRedirect('/login');
        $this->getJson('/traslados/cuenta?cuenta=2080100000053')->assertUnauthorized();
        $this->postJson('/traslados', [])->assertUnauthorized();
    }

    public function test_valida_datos_del_traslado(): void
    {
        $this->mock(RegistrarTraslado::class)->shouldNotReceive('ejecutar');

        $this->postJson('/traslados', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cuenta_origen', 'cuenta_destino', 'cantidad_origen', 'cantidad_destino']);

        $this->postJson('/traslados', [
            'cuenta_origen' => '2080100000053',
            'cuenta_destino' => '2080100000053',
            'cantidad_origen' => 0,
            'cantidad_destino' => -1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cuenta_destino', 'cantidad_origen', 'cantidad_destino']);
    }

    public function test_registra_traslado_y_devuelve_dual(): void
    {
        $this->mock(RegistrarTraslado::class)
            ->shouldReceive('ejecutar')
            ->once()
            ->withArgs(function (
                string $origen,
                string $destino,
                string $cantOrigen,
                string $cantDestino,
                string $usuario,
                Carbon $fecha,
            ) {
                return $origen === '2080100000053'
                    && $destino === '2080100000054'
                    && $cantOrigen === '2'
                    && $cantDestino === '2'
                    && $usuario === self::USUARIO_PRUEBAS
                    && $fecha->toDateString() === '2026-12-16';
            })
            ->andReturn([
                'dual' => 642955,
                'noregs' => [642955, 642956, 642957],
                'cuenta_origen' => '2080100000053',
                'cuenta_destino' => '2080100000054',
                'cantidad_origen' => '2.000000',
                'cantidad_destino' => '2.000000',
                'monto_dif' => '0.000000',
            ]);

        $this->postJson('/traslados', [
            'cuenta_origen' => '2080100000053',
            'cuenta_destino' => '2080100000054',
            'cantidad_origen' => '2',
            'cantidad_destino' => '2',
            'fecha' => '2026-12-16',
        ])
            ->assertCreated()
            ->assertJsonPath('dual', 642955)
            ->assertJsonPath('noregs', [642955, 642956, 642957])
            ->assertJsonPath('url', route('registros.show', 642955));
    }
}
