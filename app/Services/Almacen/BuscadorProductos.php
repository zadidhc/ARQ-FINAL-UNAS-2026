<?php

namespace App\Services\Almacen;

use App\Models\Cuenta;
use Illuminate\Database\ConnectionResolverInterface;

/**
 * Buscador del legacy: términos separados por ";" (todos deben aparecer) y filtro por almacén.
 */
class BuscadorProductos
{
    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /** @return list<array{link: string, nombre: string}> */
    public function almacenes(): array
    {
        $c = $this->db->connection('firebird');
        $filas = $c->select("SELECT LINK, DETALLE FROM CUENTAS WHERE ULINK = '208' AND LINK <> '208' ORDER BY LINK");

        if (! $filas) {
            $link = (string) config('inventario.ajuste.cuenta_stock', '20801');
            $filas = $c->select('SELECT LINK, DETALLE FROM CUENTAS WHERE LINK = ?', [$link]);
            if (! $filas) {
                return [['link' => $link, 'nombre' => $link]];
            }
        }

        return array_map(fn ($f) => ['link' => trim((string) $f->LINK), 'nombre' => self::utf8(trim((string) $f->DETALLE))], $filas);
    }

    /** @return list<array<string, mixed>> */
    public function buscar(string $texto, string $almacen = ''): array
    {
        $terminos = array_values(array_filter(array_map('trim', explode(';', $texto)), fn ($t) => $t !== ''));
        if (! $terminos) {
            return [];
        }

        $where = ['ESPRODUCTO = ?'];
        $bind = [Cuenta::TIPO_PRODUCTO];

        if ($almacen !== '') {
            $where[] = 'ULINK = ?';
            $bind[] = $almacen;
        }

        foreach (array_slice($terminos, 0, 6) as $t) {
            $patron = '%'.addcslashes(mb_strtoupper($t), '%_\\').'%';
            $where[] = "(UPPER(DETALLE) LIKE ? ESCAPE '\\' OR UPPER(PRODUCTO) LIKE ? ESCAPE '\\')";
            array_push($bind, $patron, $patron);
        }

        $col = config('movimientos.columna_precio');
        $extra = '';
        if ($col && preg_match('/^[A-Z0-9_]+$/', (string) $col)) {
            $extra = ", $col AS PRECIO";
        }

        $sql = "SELECT FIRST 50 NOREG, LINK, DETALLE, PRODUCTO, UNIDAD, PC, CANTIDAD$extra FROM CUENTAS WHERE "
            .implode(' AND ', $where).' ORDER BY DETALLE';

        return array_map(fn ($f) => [
            'noreg' => (int) $f->NOREG,
            'link' => trim((string) $f->LINK),
            'descripcion' => self::utf8(trim((string) $f->DETALLE)),
            'codigo' => self::utf8(trim((string) $f->PRODUCTO)),
            'unidad' => trim((string) $f->UNIDAD),
            'pc' => LineasMovimiento::texto((string) $f->PC),
            'pu' => isset($f->PRECIO) ? LineasMovimiento::texto((string) $f->PRECIO) : null,
            'stock' => LineasMovimiento::texto((string) $f->CANTIDAD),
        ], $this->db->connection('firebird')->select($sql, $bind));
    }

    private static function utf8(string $s): string
    {
        return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    }
}