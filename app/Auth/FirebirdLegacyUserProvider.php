<?php

namespace App\Auth;

use App\Models\UsuarioLegacy;
use App\Services\Auth\CifradoLegacy;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * Proveedor de autenticación de Laravel contra la tabla legacy FBUSERSV4.
 */
class FirebirdLegacyUserProvider implements UserProvider
{
    private const COLUMNAS = [
        'NICK',
        'CATEGORIA',
        'CLAVE',
        'NOMBRE',
        'APELLIDOPAT',
        'APELLIDOMAT',
        'PERMISOS',
        'PUNTO_VENTA',
        'TURNO',
    ];

    public function __construct(private readonly CifradoLegacy $cifrado) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        $nick = $this->normalizarNick((string) $identifier);

        if ($nick === '') {
            return null;
        }

        return UsuarioLegacy::query()
            ->select(self::COLUMNAS)
            ->whereRaw('UPPER(TRIM(NICK)) = ?', [$nick])
            ->first();
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        // FBUSERSV4 no soporta remember_token.
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        // No se modifica la tabla FBUSERSV4.
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $nickRaw = $credentials['username'] ?? $credentials['NICK'] ?? null;

        if (! is_string($nickRaw)) {
            return null;
        }

        return $this->retrieveById($nickRaw);
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '') {
            return false;
        }

        return $this->cifrado->verificar($password, $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        // Las contraseñas legacy en FBUSERSV4 no deben reescribirse.
    }

    private function normalizarNick(string $nick): string
    {
        return mb_strtoupper(trim($nick));
    }
}

