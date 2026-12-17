<?php

namespace Tests\Unit;

use App\Auth\FirebirdLegacyUserProvider;
use App\Models\UsuarioLegacy;
use App\Services\Auth\CifradoLegacy;
use LogicException;
use Tests\TestCase;

class CifradoLegacyTest extends TestCase
{
    protected bool $autenticar = false;

    private CifradoLegacy $cifrado;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cifrado = new CifradoLegacy;
    }

    public function test_replica_exacta_de_los_79_caracteres_de_cifrado_pas(): void
    {
        $entrada = '0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\]^_`abcdefghijklmnopqrstuvwxyz{|}~';
        $esperadoPascal = 'MjyJ^v=qgew/pX`{b?Hx\48][lf<RzUd}WaouV|~2T5>QI1BC6_:NLFO30DKh7;kcZ9ArstGPim@YSE';

        $this->assertSame(79, strlen($entrada));
        $this->assertSame(79, strlen($esperadoPascal));
        $this->assertSame($esperadoPascal, $this->cifrado->cifrar($entrada));
    }

    public function test_conserva_caracteres_fuera_de_la_tabla_de_sustitucion(): void
    {
        $this->assertSame(' !#-. ', $this->cifrado->cifrar(' !#-. '));
        $this->assertSame('6_: jyJ', $this->cifrado->cifrar('abc 123'));
    }

    public function test_verifica_ignorando_unicamente_espacios_finales(): void
    {
        $almacenadaConEspacios = $this->cifrado->cifrar('Abcd1234$').'     ';

        $this->assertTrue($this->cifrado->verificar('Abcd1234$', $almacenadaConEspacios));
        $this->assertFalse($this->cifrado->verificar('Abcd1234$', ' '.$almacenadaConEspacios));
        $this->assertFalse($this->cifrado->verificar('abcd1234$', $almacenadaConEspacios));
        $this->assertFalse($this->cifrado->verificar('', $almacenadaConEspacios));
        $this->assertFalse($this->cifrado->verificar('Abcd1234$', '   '));
    }

    public function test_usuario_legacy_es_solo_lectura_y_sin_remember_token(): void
    {
        $usuario = (new UsuarioLegacy)->forceFill([
            'NICK' => 'ADMIN   ',
            'CATEGORIA' => 'aDmIn   ',
            'CLAVE' => $this->cifrado->cifrar('secreto'),
        ]);

        $this->assertSame('NICK', $usuario->getAuthIdentifierName());
        $this->assertSame('ADMIN', $usuario->getAuthIdentifier());
        $this->assertSame('ADMIN', $usuario->username);
        $this->assertSame('ADMIN', $usuario->categoria());
        $this->assertTrue($usuario->esAdmin());
        $this->assertFalse($usuario->esAlmacen());
        $this->assertTrue($usuario->tieneCategoriaPermitida());
        $this->assertSame('CLAVE', $usuario->getAuthPasswordName());
        $this->assertNull($usuario->getRememberToken());
        $this->assertSame('', $usuario->getRememberTokenName());

        $usuarioAlmacen = (new UsuarioLegacy)->forceFill([
            'NICK' => 'user_alm ',
            'CATEGORIA' => 'almacen   ',
        ]);
        $this->assertSame('ALMACEN', $usuarioAlmacen->categoria());
        $this->assertTrue($usuarioAlmacen->esAlmacen());
        $this->assertTrue($usuarioAlmacen->tieneCategoriaPermitida());

        $usuarioVendedor = (new UsuarioLegacy)->forceFill([
            'NICK' => 'vend ',
            'CATEGORIA' => 'vendedor   ',
        ]);
        $this->assertSame('VENDEDOR', $usuarioVendedor->categoria());
        $this->assertFalse($usuarioVendedor->tieneCategoriaPermitida());

        $usuario->setRememberToken('token-ignorado');
        $this->assertNull($usuario->getRememberToken());

        $this->expectException(LogicException::class);
        $usuario->save();
    }

    public function test_provider_valida_credenciales_y_no_rehashea_ni_actualiza_token(): void
    {
        $provider = new FirebirdLegacyUserProvider($this->cifrado);
        $claveCifrada = $this->cifrado->cifrar('ClaveSegura99');

        $usuario = (new UsuarioLegacy)->forceFill([
            'NICK' => 'SYSDBA',
            'CATEGORIA' => 'ADMIN',
            'CLAVE' => $claveCifrada.'   ',
        ]);

        $this->assertTrue($provider->validateCredentials($usuario, ['password' => 'ClaveSegura99']));
        $this->assertFalse($provider->validateCredentials($usuario, ['password' => 'Incorrecta']));
        $this->assertFalse($provider->validateCredentials($usuario, ['password' => '']));
        $this->assertFalse($provider->validateCredentials($usuario, []));

        // No debe modificar CLAVE ni remember_token.
        $provider->rehashPasswordIfRequired($usuario, ['password' => 'ClaveSegura99'], true);
        $provider->updateRememberToken($usuario, 'nuevo-token');

        $this->assertSame($claveCifrada.'   ', $usuario->getAuthPassword());
        $this->assertNull($usuario->getRememberToken());
        $this->assertNull($provider->retrieveByToken('SYSDBA', 'cualquiera'));
    }
}

