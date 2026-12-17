<?php

namespace Tests\Integration;

use App\Auth\FirebirdLegacyUserProvider;
use App\Models\UsuarioLegacy;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;
use Throwable;

/**
 * Pruebas de integración contra la tabla FBUSERSV4 en la copia de pruebas de Firebird (solo lectura).
 */
class AuthLegacyFirebirdTest extends TestCase
{
    protected bool $autenticar = false;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $existe = DB::connection('firebird')->getSchemaBuilder()->hasTable('FBUSERSV4');
        } catch (Throwable $e) {
            $this->markTestSkipped('Base Firebird de pruebas no disponible: '.$e->getMessage());
        }

        if (! $existe) {
            $this->markTestSkipped('No existe la tabla FBUSERSV4 en la base de pruebas.');
        }
    }

    public function test_fbusersv4_tiene_columnas_nick_clave_categoria(): void
    {
        $fila = DB::connection('firebird')->selectOne(
            'SELECT FIRST 1 NICK, CLAVE, CATEGORIA FROM FBUSERSV4'
        );

        $this->assertNotNull($fila);
        $datos = (array) $fila;
        $this->assertArrayHasKey('NICK', $datos);
        $this->assertArrayHasKey('CLAVE', $datos);
        $this->assertArrayHasKey('CATEGORIA', $datos);
    }

    public function test_provider_recupera_admin_real_y_rechaza_clave_erronea(): void
    {
        $admin = UsuarioLegacy::query()
            ->whereRaw("UPPER(TRIM(CATEGORIA)) = 'ADMIN'")
            ->first(['NICK', 'CATEGORIA', 'CLAVE']);

        if (! $admin) {
            $this->markTestSkipped('No existe usuario ADMIN en FBUSERSV4.');
        }

        $provider = app(FirebirdLegacyUserProvider::class);
        $recuperado = $provider->retrieveByCredentials(['username' => strtolower((string) $admin->getAuthIdentifier())]);

        $this->assertInstanceOf(UsuarioLegacy::class, $recuperado);
        $this->assertSame($admin->getAuthIdentifier(), $recuperado->getAuthIdentifier());
        $this->assertSame('ADMIN', $recuperado->categoria());
        $this->assertFalse($provider->validateCredentials($recuperado, ['password' => 'CLAVE_INCORRECTA_PRUEBA']));

        $this->expectException(LogicException::class);
        $recuperado->save();
    }
}

