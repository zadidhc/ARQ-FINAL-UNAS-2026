<?php

namespace App\Models;

use App\Models\Concerns\SoloLectura;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Usuario legacy de la tabla FBUSERSV4 en Firebird (solo lectura).
 *
 * @property string $NICK
 * @property string|null $CATEGORIA
 * @property string|null $CLAVE
 * @property string|null $NOMBRE
 * @property string|null $APELLIDOPAT
 * @property string|null $APELLIDOMAT
 */
class UsuarioLegacy extends FirebirdModel implements Authenticatable
{
    use SoloLectura;

    public const CATEGORIA_ADMIN = 'ADMIN';

    public const CATEGORIA_ALMACEN = 'ALMACEN';

    protected $table = 'FBUSERSV4';

    protected $primaryKey = 'NICK';

    protected $keyType = 'string';

    protected $hidden = [
        'CLAVE',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'NICK';
    }

    public function getAuthIdentifier(): mixed
    {
        return rtrim((string) $this->getAttribute('NICK'), ' ');
    }

    public function getAuthPasswordName(): string
    {
        return 'CLAVE';
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->getAttribute('CLAVE') ?? '');
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // FBUSERSV4 no posee columna remember_token.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    /** Compatibilidad con vistas y controladores existentes que leen ->username. */
    public function getUsernameAttribute(): string
    {
        return mb_strtoupper(trim((string) ($this->attributes['NICK'] ?? '')));
    }

    public function categoria(): string
    {
        return mb_strtoupper(trim((string) ($this->attributes['CATEGORIA'] ?? '')));
    }

    public function esAdmin(): bool
    {
        return $this->categoria() === self::CATEGORIA_ADMIN;
    }

    public function esAlmacen(): bool
    {
        return $this->categoria() === self::CATEGORIA_ALMACEN;
    }

    public function tieneCategoriaPermitida(): bool
    {
        return $this->esAdmin() || $this->esAlmacen();
    }
}

