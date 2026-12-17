<?php

namespace App\Services\Almacen;

use App\Models\Cuenta;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Registra un traslado de productos entre cuentas de almacén en REGISTRO (TIPO_SESION = 30).
 *
 * Inserta exactamente tres filas dentro de una única transacción:
 *   1) Salida del producto origen (cantidad negativa, ULINK = cuenta origen, DUAL = su propio NOREG)
 *   2) Ingreso del producto destino (cantidad positiva, ULINK = cuenta destino, DUAL = primer NOREG)
 *   3) Ajuste de diferencia monetaria "Dif." (CANTIDAD = null, ULINK = cuenta destino, DUAL = primer NOREG)
 *
 * Los triggers RECALCULO_R_INSERTAR actualizan CUENTAS.CANTIDAD y CUENTAS.MONTO automáticamente.
 */
class RegistrarTraslado
{
    public const TIPO_SESION = 30;

    public const IGV_DEFECTO = '0.180000';

    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * Ejecuta el traslado recibiendo las cuentas (CUENTAS.LINK) por parámetro.
     *
     * @return array{
     *     dual: int,
     *     noregs: array{0: int, 1: int, 2: int},
     *     cuenta_origen: string,
     *     cuenta_destino: string,
     *     cantidad_origen: string,
     *     cantidad_destino: string,
     *     monto_dif: string,
     * }
     *
     * @throws ValidationException si alguna cuenta no existe, no es producto, son iguales o no hay stock suficiente
     */
    public function ejecutar(
        string $cuentaOrigen,
        string $cuentaDestino,
        string|int|float $cantidadOrigen,
        string|int|float $cantidadDestino,
        string $usuario,
        ?CarbonInterface $fecha = null,
    ): array {
        $cuentaOrigen = trim($cuentaOrigen);
        $cuentaDestino = trim($cuentaDestino);
        $cantOrigen = LineasMovimiento::decimal((string) $cantidadOrigen);
        $cantDestino = LineasMovimiento::decimal((string) $cantidadDestino);
        $fecha ??= Carbon::today();
        $usuario = mb_strtoupper(trim($usuario));

        if ($cuentaOrigen === '' || $cuentaDestino === '') {
            throw ValidationException::withMessages([
                'cuenta_origen' => 'Debe indicar la cuenta de origen y la cuenta de destino.',
            ]);
        }

        if ($cuentaOrigen === $cuentaDestino) {
            throw ValidationException::withMessages([
                'cuenta_destino' => 'La cuenta destino debe ser distinta a la cuenta origen.',
            ]);
        }

        if (bccomp($cantOrigen, '0', 6) <= 0) {
            throw ValidationException::withMessages([
                'cantidad_origen' => 'La cantidad de origen debe ser mayor que cero.',
            ]);
        }

        if (bccomp($cantDestino, '0', 6) <= 0) {
            throw ValidationException::withMessages([
                'cantidad_destino' => 'La cantidad de destino debe ser mayor que cero.',
            ]);
        }

        $config = config('inventario');
        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use (
            $conexion,
            $cuentaOrigen,
            $cuentaDestino,
            $cantOrigen,
            $cantDestino,
            $usuario,
            $fecha,
            $config,
        ) {
            // Bloquear en orden determinístico por LINK para evitar interbloqueos.
            $enlaces = [$cuentaOrigen, $cuentaDestino];
            sort($enlaces);

            $bloqueados = [];
            foreach ($enlaces as $enlace) {
                $campo = $enlace === $cuentaOrigen ? 'cuenta_origen' : 'cuenta_destino';
                $bloqueados[$enlace] = $this->bloquearProducto($conexion, $enlace, $campo);
            }

            $origen = $bloqueados[$cuentaOrigen];
            $destino = $bloqueados[$cuentaDestino];

            if (! ($config['permitir_stock_negativo'] ?? false)
                && bccomp($cantOrigen, LineasMovimiento::decimal((string) ($origen['CANTIDAD'] ?? '0')), 6) > 0) {
                throw ValidationException::withMessages([
                    'cantidad_origen' => sprintf(
                        'Stock insuficiente de %s: hay %s y se quiere trasladar %s.',
                        trim((string) $origen['DETALLE']),
                        LineasMovimiento::texto((string) ($origen['CANTIDAD'] ?? '0')),
                        LineasMovimiento::texto($cantOrigen),
                    ),
                ]);
            }

            $generador = (string) ($config['generador'] ?? 'GENNROREG');
            $noregOrigen = $this->siguienteNumero($conexion, $generador);
            $noregDestino = $this->siguienteNumero($conexion, $generador);
            $noregDif = $this->siguienteNumero($conexion, $generador);

            $lineas = self::construirLineas(
                $origen,
                $destino,
                $cantOrigen,
                $cantDestino,
                $noregOrigen,
                $noregDestino,
                $noregDif,
                $usuario,
                $fecha,
            );

            $sumaMonto = bcadd(bcadd($lineas[0]['MONTO'], $lineas[1]['MONTO'], 6), $lineas[2]['MONTO'], 6);
            if (bccomp($sumaMonto, '0', 6) !== 0) {
                throw new LogicException('El traslado no cuadra: la suma de MONTO de las tres filas no es cero.');
            }

            foreach ($lineas as $linea) {
                $conexion->table('REGISTRO')->insert($linea);
            }

            return [
                'dual' => $noregOrigen,
                'noregs' => [$noregOrigen, $noregDestino, $noregDif],
                'cuenta_origen' => $origen['LINK'],
                'cuenta_destino' => $destino['LINK'],
                'cantidad_origen' => $cantOrigen,
                'cantidad_destino' => $cantDestino,
                'monto_dif' => $lineas[2]['MONTO'],
            ];
        });
    }

    /**
     * Construye las tres filas exactas de REGISTRO respetando la estructura de traslados.xlsx.
     *
     * @param  array<string, mixed>  $origen
     * @param  array<string, mixed>  $destino
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}
     */
    public static function construirLineas(
        array $origen,
        array $destino,
        string $cantidadOrigen,
        string $cantidadDestino,
        int $noregOrigen,
        int $noregDestino,
        int $noregDif,
        string $usuario,
        CarbonInterface $fecha,
    ): array {
        $cantOrigen = LineasMovimiento::decimal($cantidadOrigen);
        $cantDestino = LineasMovimiento::decimal($cantidadDestino);

        $pcOrigen = LineasMovimiento::decimal((string) ($origen['PC'] ?? '0'));
        $pvOrigen = LineasMovimiento::decimal((string) ($origen['PV'] ?? $pcOrigen));
        $puOrigen = LineasMovimiento::decimal((string) ($origen['PU'] ?? '0'));

        $pcDestino = LineasMovimiento::decimal((string) ($destino['PC'] ?? '0'));
        $pvDestino = LineasMovimiento::decimal((string) ($destino['PV'] ?? $pcDestino));
        $puDestino = LineasMovimiento::decimal((string) ($destino['PU'] ?? '0'));

        $cantidadNegativa = bcmul($cantOrigen, '-1', 6);
        $montoOrigen = bcmul($cantidadNegativa, $pcOrigen, 6);
        $montoDestino = bcmul($cantDestino, $pcDestino, 6);
        $montoDif = bcmul(bcadd($montoOrigen, $montoDestino, 6), '-1', 6);

        $nick = self::corto(mb_strtoupper(trim($usuario)), 32);
        $fechaTexto = $fecha->toDateString();

        // FECHADETALLE y UNIDADPRODUCTO son columnas COMPUTED BY en REGISTRO: no se envían.
        $comunes = [
            'FECHA' => $fechaTexto,
            'PRODUCTO' => null,
            'CALCULO' => null,
            'CANCELADO' => 0,
            'RESTO' => 0,
            'TURNO' => 0,
            'TIPO_SESION' => self::TIPO_SESION,
            'NICK' => $nick,
            'DUAL' => $noregOrigen,
            'ITEM' => 0,
        ];

        $detalleOrigen = 'TRASLADO A '.trim((string) ($destino['DETALLE'] ?? ''));
        $detalleDestino = 'TRASLADO DE '.trim((string) ($origen['DETALLE'] ?? ''));
        $detalleDif = sprintf(
            'Dif. por traslado de productos %s a %s',
            trim((string) $origen['LINK']),
            trim((string) $destino['LINK']),
        );

        $filaOrigen = $comunes + [
            'NOREG' => $noregOrigen,
            'DETALLE' => self::corto($detalleOrigen, 250),
            'UNIDAD' => self::corto(self::textoONull($origen['UNIDAD'] ?? null), 18),
            'ULINK' => trim((string) $origen['LINK']),
            'CANTIDAD' => $cantidadNegativa,
            'PC' => $pcOrigen,
            'PV' => $pvOrigen,
            'MONTO' => $montoOrigen,
            'IGV' => self::IGV_DEFECTO,
            'PU' => $puOrigen,
            'SUBTOTAL' => $montoOrigen,
            'PU_OR' => $puOrigen,
            'ESPRODUCTO' => (int) ($origen['ESPRODUCTO'] ?? Cuenta::TIPO_PRODUCTO),
        ];

        $filaDestino = $comunes + [
            'NOREG' => $noregDestino,
            'DETALLE' => self::corto($detalleDestino, 250),
            'UNIDAD' => self::corto(self::textoONull($destino['UNIDAD'] ?? null), 18),
            'ULINK' => trim((string) $destino['LINK']),
            'CANTIDAD' => $cantDestino,
            'PC' => $pcDestino,
            'PV' => $pvDestino,
            'MONTO' => $montoDestino,
            'IGV' => self::IGV_DEFECTO,
            'PU' => $puDestino,
            'SUBTOTAL' => $montoDestino,
            'PU_OR' => $puDestino,
            'ESPRODUCTO' => (int) ($destino['ESPRODUCTO'] ?? Cuenta::TIPO_PRODUCTO),
        ];

        // En la fila "Dif.", CANTIDAD e IGV son NULL para que el trigger solo actualice MONTO.
        $filaDif = $comunes + [
            'NOREG' => $noregDif,
            'DETALLE' => self::corto($detalleDif, 250),
            'UNIDAD' => null,
            'ULINK' => trim((string) $destino['LINK']),
            'CANTIDAD' => null,
            'PC' => $pcDestino,
            'PV' => $pvDestino,
            'MONTO' => $montoDif,
            'IGV' => null,
            'PU' => $puDestino,
            'SUBTOTAL' => $montoDif,
            'PU_OR' => $puDestino,
            'ESPRODUCTO' => (int) ($destino['ESPRODUCTO'] ?? Cuenta::TIPO_PRODUCTO),
        ];

        return [$filaOrigen, $filaDestino, $filaDif];
    }

    /**
     * Lee y bloquea la fila del producto en CUENTAS hasta el fin de la transacción.
     *
     * @return array<string, mixed>
     */
    private function bloquearProducto(ConnectionInterface $conexion, string $link, string $campoError): array
    {
        if (mb_strlen($link) > Cuenta::LARGO_LINK) {
            throw ValidationException::withMessages([
                $campoError => "La cuenta {$link} excede el largo máximo permitido.",
            ]);
        }

        $fila = $conexion->selectOne(
            'SELECT NOREG, LINK, ULINK, DETALLE, PRODUCTO, UNIDAD, PC, PV, PU, CANTIDAD, ESPRODUCTO FROM CUENTAS WHERE LINK = ? WITH LOCK',
            [$link]
        );

        if (! $fila || (int) $fila->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
            throw ValidationException::withMessages([
                $campoError => "La cuenta {$link} no existe o no corresponde a un producto.",
            ]);
        }

        if ($conexion->table('CUENTAS')->where('ULINK', $link)->exists()) {
            throw ValidationException::withMessages([
                $campoError => "La cuenta {$link} es una cuenta contenedora, no un producto trasladable.",
            ]);
        }

        return (array) $fila;
    }

    private function siguienteNumero(ConnectionInterface $conexion, string $generador): int
    {
        if (! preg_match('/^[A-Z0-9_$]+$/', $generador)) {
            throw new \InvalidArgumentException('Nombre de generador inválido.');
        }

        return (int) $conexion->selectOne("SELECT GEN_ID($generador, 1) AS ID FROM RDB\$DATABASE")->ID;
    }

    private static function textoONull(mixed $valor): ?string
    {
        $texto = trim((string) ($valor ?? ''));

        return $texto === '' ? null : $texto;
    }

    private static function corto(?string $texto, int $largo): ?string
    {
        return $texto === null ? null : mb_substr($texto, 0, $largo);
    }
}
