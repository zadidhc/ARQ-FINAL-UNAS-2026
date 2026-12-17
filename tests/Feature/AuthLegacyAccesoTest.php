<?php

namespace Tests\Feature;

use App\Auth\FirebirdLegacyUserProvider;
use App\Http\Controllers\Auth\LoginController;
use App\Models\UsuarioLegacy;
use App\Services\Almacen\AjustarStock;
use App\Services\Almacen\RegistrarMovimiento;
use App\Services\Auth\CifradoLegacy;
use App\Services\EstadoBaseDatos;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pruebas de autenticación legacy y control de acceso por categoría
 * utilizando usuarios simulados con roles explícitos (sin tocar FBUSERSV4).
 */
class AuthLegacyAccesoTest extends TestCase
{
    protected bool $autenticar = false;

    /** @var array<string, UsuarioLegacy> */
    private array $usuariosSimulados = [];

    protected function setUp(): void
    {
        parent::setUp();

        $cifrado = new CifradoLegacy;

        $this->usuariosSimulados = [
            'ADMIN_SIM' => $this->crearUsuario('ADMIN_SIM', 'admin  ', $cifrado->cifrar('AdminClave1').'  '),
            'ALMACEN_SIM' => $this->crearUsuario('ALMACEN_SIM', 'almacen   ', $cifrado->cifrar('AlmacenClave1').'   '),
            'VENDEDOR_SIM' => $this->crearUsuario('VENDEDOR_SIM', 'vendedor  ', $cifrado->cifrar('VendedorClave1')),
            'DESCONOCIDO_SIM' => $this->crearUsuario('DESCONOCIDO_SIM', 'AUDITOR ', $cifrado->cifrar('AuditorClave1')),
        ];

        $usuarios = $this->usuariosSimulados;

        Auth::provider('fbusersv4', function ($app) use ($cifrado, $usuarios) {
            return new class($cifrado, $usuarios) extends FirebirdLegacyUserProvider
            {
                /** @param array<string, UsuarioLegacy> $usuarios */
                public function __construct(CifradoLegacy $cifrado, private readonly array $usuarios)
                {
                    parent::__construct($cifrado);
                }

                public function retrieveById($identifier): ?Authenticatable
                {
                    $nick = mb_strtoupper(trim((string) $identifier));

                    return $this->usuarios[$nick] ?? null;
                }
            };
        });

        Auth::forgetGuards();

        foreach (array_keys($this->usuariosSimulados) as $nick) {
            RateLimiter::clear($nick.'|127.0.0.1');
        }

        // Rutas auxiliares en memoria para comprobar protección de módulos futuros (traslados / movimientos / buscador).
        Route::middleware(['web', 'auth'])->group(function () {
            Route::get('/traslados', fn () => response('traslados get', 200))->name('traslados.index');
            Route::post('/traslados', fn () => response('traslados post', 200))->name('traslados.store');
            Route::get('/movimientos', fn () => response('movimientos get', 200))->name('movimientos.index');
            Route::post('/movimientos', fn () => response('movimientos post', 200))->name('movimientos.store');
            Route::get('/productos/buscar', fn () => response('productos buscar', 200))->name('productos.buscar');
            Route::get('/productos', fn () => response('productos listado', 200))->name('productos.index');
            Route::post('/cuentas/accion', fn () => response('cuentas post', 200));
            Route::post('/registros/accion', fn () => response('registros post', 200));
        });
    }

    private function crearUsuario(string $nick, ?string $categoria, string $claveCifrada = ''): UsuarioLegacy
    {
        return (new UsuarioLegacy)->forceFill([
            'NICK' => $nick,
            'CATEGORIA' => $categoria,
            'CLAVE' => $claveCifrada,
        ]);
    }

    public function test_login_admin_correcto_e_incorrecto_sin_remember_token(): void
    {
        $this->post('/login', [
            'username' => 'admin_sim',
            'password' => 'AdminClave1',
            'recordar' => '1',
        ])
            ->assertRedirect(route('cuentas.index'))
            ->assertCookieMissing(auth()->guard()->getRecallerName());

        $this->assertAuthenticated();
        $this->assertSame('ADMIN_SIM', auth()->user()->username);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'username' => 'ADMIN_SIM',
            'password' => 'ClaveErronea',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_almacen_correcto_redirige_a_almacen_y_permite_logout(): void
    {
        $this->post('/login', [
            'username' => 'almacen_sim',
            'password' => 'AlmacenClave1',
        ])->assertRedirect(route('almacen.create'));

        $this->assertAuthenticated();
        $this->assertSame('ALMACEN_SIM', auth()->user()->username);

        $this->get('/login')->assertRedirect(route('almacen.create'));

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_rechaza_usuario_inexistente_y_categoria_desconocida(): void
    {
        $this->post('/login', [
            'username' => 'NO_EXISTE',
            'password' => 'Cualquiera',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', [
            'username' => 'VENDEDOR_SIM',
            'password' => 'VendedorClave1',
        ])->assertForbidden();
        $this->assertGuest();
    }

    public function test_bloqueo_por_intentos_fallidos_sigue_activo(): void
    {
        for ($i = 0; $i < LoginController::MAX_INTENTOS; $i++) {
            $this->post('/login', ['username' => 'ADMIN_SIM', 'password' => 'incorrecta']);
        }

        $this->post('/login', ['username' => 'ADMIN_SIM', 'password' => 'AdminClave1'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_admin_tiene_acceso_total_en_get_y_post(): void
    {
        $this->mock(EstadoBaseDatos::class)->shouldReceive('verificar')->andReturn([
            'conectado' => false,
            'conexion' => 'firebird',
            'base' => null,
            'charset' => null,
            'ods' => null,
            'fecha_servidor' => null,
            'error' => 'simulado',
        ]);
        $this->mock(RegistrarMovimiento::class)->shouldNotReceive('ejecutar');
        $this->mock(AjustarStock::class)->shouldNotReceive('ejecutar');

        $this->actingAs($this->usuariosSimulados['ADMIN_SIM']);

        $this->get('/')->assertOk()->assertSee('Cuentas')->assertSee('Registro')->assertSee('Almacén');
        $this->get('/estado')->assertStatus(503);
        $this->get('/almacen/nuevo')->assertOk();
        $this->get('/ajuste-stock')->assertOk();
        $this->get('/traslados')->assertOk();
        $this->post('/traslados')->assertOk();
        $this->get('/movimientos')->assertOk();
        $this->post('/movimientos')->assertOk();

        // POST pasa el middleware de autorización y llega a validación del controlador (no 403).
        $this->post('/almacen', [])->assertSessionHasErrors();
        $this->postJson('/ajuste-stock', [])->assertUnprocessable();

        // Verifica que el middleware permite a ADMIN pasar hacia /cuentas y /registros.
        $middleware = new \App\Http\Middleware\AutorizarCategoriaLegacy;
        foreach (['/cuentas', '/cuentas/1', '/registros', '/registros/1'] as $ruta) {
            $req = \Illuminate\Http\Request::create($ruta, 'GET');
            $req->setUserResolver(fn () => $this->usuariosSimulados['ADMIN_SIM']);
            $resp = $middleware->handle($req, fn () => response('ok', 200));
            $this->assertSame(200, $resp->getStatusCode());
        }
    }

    public function test_almacen_solo_accede_a_almacen_ajuste_y_traslados_en_get_y_post(): void
    {
        $this->mock(RegistrarMovimiento::class)->shouldNotReceive('ejecutar');
        $this->mock(AjustarStock::class)->shouldNotReceive('ejecutar');

        $this->actingAs($this->usuariosSimulados['ALMACEN_SIM']);

        $this->get('/almacen/nuevo')
            ->assertOk()
            ->assertSee('Almacén')
            ->assertSee('Ajuste de stock')
            ->assertDontSee('<a href="'.route('cuentas.index').'"', false)
            ->assertDontSee('<a href="'.route('registros.index').'"', false);

        $this->getJson('/almacen/productos')->assertUnprocessable();
        $this->post('/almacen', [])->assertSessionHasErrors();

        $this->get('/ajuste-stock')->assertOk();
        $this->getJson('/ajuste-stock/productos')->assertUnprocessable();
        $this->postJson('/ajuste-stock', [])->assertUnprocessable();

        $this->get('/traslados')->assertOk();
        $this->post('/traslados')->assertOk();
        $this->get('/productos/buscar')->assertOk();

        // Rutas prohibidas para ALMACEN (GET y POST) -> HTTP 403.
        foreach (['/cuentas', '/cuentas/1', '/registros', '/registros/1', '/', '/estado', '/movimientos', '/productos'] as $ruta) {
            $this->get($ruta)->assertForbidden();
        }

        $this->post('/movimientos')->assertForbidden();
        $this->post('/cuentas/accion')->assertForbidden();
        $this->post('/registros/accion')->assertForbidden();
    }

    public function test_categorias_desconocidas_reciben_403_en_get_y_post_pero_pueden_cerrar_sesion(): void
    {
        foreach ([$this->usuariosSimulados['VENDEDOR_SIM'], $this->usuariosSimulados['DESCONOCIDO_SIM'], $this->crearUsuario('SIN_CAT', null)] as $usuario) {
            $this->actingAs($usuario);

            foreach (['/', '/estado', '/cuentas', '/cuentas/1', '/registros', '/registros/1', '/almacen/nuevo', '/ajuste-stock', '/traslados', '/movimientos'] as $ruta) {
                $this->get($ruta)->assertForbidden();
            }

            foreach (['/almacen', '/ajuste-stock', '/traslados', '/movimientos'] as $rutaPost) {
                $this->post($rutaPost, [])->assertForbidden();
            }

            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }
}

