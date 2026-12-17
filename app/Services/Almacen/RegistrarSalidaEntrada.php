<?php

namespace App\Services\Almacen;

use App\Enums\TipoMovimiento;
use App\Models\Cuenta;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Validation\ValidationException;

/**
 * Salida / entrada de productos (formSalidas.jpg). Reutiliza LineasMovimiento y ajusta lo que difiere
 * de salidas.xlsx: contrapartida del motivo, DETALLE con "Doc Nº", TURNO 0, TIPOOPERACION NULL y vacíos ''.
 * Por documento: un DUAL; por producto, 2 NOREG (contrapartida primero, luego el stock).
 */
class RegistrarSalidaEntrada
{
    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * @param  array<int, array{producto: int|string, cantidad: string|int|float}>  $items  producto = CUENTAS.NOREG
     * @return int DUAL del documento
     */
    public function ejecutar(string $direccion, string $motivo, ?string $detalle, ?string $doc, CarbonInterface $fecha, array $items, string $usuario): int
    {
        $motivos = (array) config("movimientos.motivos.$direccion");
        if (! isset($motivos[$motivo])) {
            throw ValidationException::withMessages(['motivo' => 'Motivo no válido.']);
        }

        $cuentaContra = (string) $motivos[$motivo];
        $tipo = $direccion === 'salida' ? TipoMovimiento::Salida : TipoMovimiento::Sobrante;
        $config = config('inventario');
        $mov = config('movimientos');
        $usuario = mb_strtoupper(trim($usuario));
        $items = $this->agrupar($items);

        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use ($conexion, $tipo, $motivo, $cuentaContra, $detalle, $doc, $fecha, $items, $usuario, $config, $mov) {
            if ($conexion->table('CUENTAS')->where('LINK', $cuentaContra)->value('NOREG') === null) {
                throw new \RuntimeException("No existe la cuenta contrapartida $cuentaContra en CUENTAS.");
            }

            $dual = $this->siguiente($conexion, $config['generador']);

            foreach ($items as $indice => [$noreg, $cantidad]) {
                $producto = $this->bloquear($conexion, $noreg, $indice);

                if ($tipo === TipoMovimiento::Salida && ! $config['permitir_stock_negativo']
                    && bccomp($cantidad, LineasMovimiento::decimal((string) $producto['CANTIDAD']), 6) > 0) {
                    throw ValidationException::withMessages([
                        "items.$indice.cantidad" => sprintf('Stock insuficiente de %s: hay %s y se quiere retirar %s.',
                            trim((string) $producto['DETALLE']),
                            LineasMovimiento::texto((string) $producto['CANTIDAD']),
                            LineasMovimiento::texto($cantidad)),
                    ]);
                }

                $lineas = self::lineas($tipo, $motivo, $cuentaContra, $detalle, $doc, $producto, $cantidad,
                    $dual, $this->siguiente($conexion, $config['generador']), $this->siguiente($conexion, $config['generador']),
                    $usuario, $fecha, $config, $mov);

                $conexion->table('REGISTRO')->insert($lineas[0]);
                $conexion->table('REGISTRO')->insert($lineas[1]);
            }

            return $dual;
        });
    }

    /**
     * Arma las 2 filas de REGISTRO (sin base de datos, para probar contra salidas.xlsx).
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function lineas(
        TipoMovimiento $tipo, string $motivo, string $cuentaContra, ?string $detalle, ?string $doc,
        array $producto, string $cantidad, int $dual, int $noregContra, int $noregProducto,
        string $usuario, CarbonInterface $fecha, array $config, array $mov,
    ): array {
        $cfg = ['turno' => $mov['turno'], 'tipo_operacion' => null, 'cuenta_contrapartida' => $cuentaContra] + $config;

        [$contra, $stock] = LineasMovimiento::construir($tipo, $producto, $cantidad, $dual, $noregContra, $noregProducto, $usuario, $fecha, $cfg);

        $unidad = trim((string) ($producto['UNIDAD'] ?? ''));
        $codigo = trim((string) ($producto['PRODUCTO'] ?? '')) ?: $producto['LINK'];
        $base = trim($motivo.' '.trim((string) $detalle));
        $doc = trim((string) $doc);
        if ($doc !== '') {
            $base .= " Doc Nº{$doc};";
        }
        $base .= ' '.LineasMovimiento::texto($cantidad).' '.trim("{$unidad} {$codigo}").';';
        $largo = (int) $mov['largo_detalle'];

        $contra['DETALLE'] = mb_substr($base, 0, $largo);
        $stock['DETALLE'] = mb_substr('Stock '.$base, 0, $largo);

        $vacios = ['RESPONSABLE' => '', 'NUMOP' => '', 'DNIATIENDE' => '', 'DNIMEDICO' => '', 'RCPNUMOP' => '', 'REFERENCIA' => '', 'CODIGOSUNAT' => ''];

        return [$vacios + $contra, $vacios + $stock];
    }

    private function agrupar(array $items): array
    {
        $out = [];
        $pos = [];
        foreach ($items as $i => $item) {
            $n = (int) $item['producto'];
            $c = LineasMovimiento::decimal((string) $item['cantidad']);
            if (isset($pos[$n])) {
                $out[$pos[$n]][1] = bcadd($out[$pos[$n]][1], $c, 6);
            } else {
                $pos[$n] = $i;
                $out[$i] = [$n, $c];
            }
        }

        return $out;
    }

    private function bloquear(ConnectionInterface $conexion, int $noreg, int $indice): array
    {
        $fila = $conexion->selectOne(
            'SELECT NOREG, LINK, DETALLE, PRODUCTO, UNIDAD, PC, CANTIDAD, ESPRODUCTO FROM CUENTAS WHERE NOREG = ? WITH LOCK',
            [$noreg]
        );

        if (! $fila || (int) $fila->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
            throw ValidationException::withMessages(["items.$indice.producto" => 'El producto seleccionado no existe o no es un producto.']);
        }

        return (array) $fila;
    }

    private function siguiente(ConnectionInterface $conexion, string $generador): int
    {
        if (! preg_match('/^[A-Z0-9_$]+$/', $generador)) {
            throw new \InvalidArgumentException('Nombre de generador inválido.');
        }

        return (int) $conexion->selectOne("SELECT GEN_ID($generador, 1) AS ID FROM RDB\$DATABASE")->ID;
    }
}