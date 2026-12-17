<?php

namespace Tests\Unit;

use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Verifica que las tres filas generadas coincidan exactamente con traslados.xlsx.
 */
class RegistrarTrasladoTest extends TestCase
{
    public function test_construye_tres_filas_identicas_al_excel_de_referencia(): void
    {
        $origen = [
            'LINK' => '2080100000053',
            'DETALLE' => 'Ajinomen Gallina 50g',
            'UNIDAD' => 'NIU',
            'PC' => '3.400000',
            'PV' => '3.400000',
            'PU' => '4.500000',
            'ESPRODUCTO' => 1,
        ];

        $destino = [
            'LINK' => '2080100000054',
            'DETALLE' => 'Ajinomen Gallina Picante 50g',
            'UNIDAD' => 'NIU',
            'PC' => '3.400000',
            'PV' => '3.400000',
            'PU' => '4.500000',
            'ESPRODUCTO' => 1,
        ];

        $lineas = RegistrarTraslado::construirLineas(
            $origen,
            $destino,
            '2',
            '2',
            642955,
            642956,
            642957,
            'sysdba',
            Carbon::parse('2026-12-16'),
        );

        $this->assertCount(3, $lineas);

        [$filaOrigen, $filaDestino, $filaDif] = $lineas;

        // Fila 1: Origen (cantidad negativa)
        $this->assertSame(642955, $filaOrigen['NOREG']);
        $this->assertSame(642955, $filaOrigen['DUAL']);
        $this->assertSame('2026-12-16', $filaOrigen['FECHA']);
        $this->assertSame('TRASLADO A Ajinomen Gallina Picante 50g', $filaOrigen['DETALLE']);
        $this->assertSame('NIU', $filaOrigen['UNIDAD']);
        $this->assertSame(30, $filaOrigen['TIPO_SESION']);
        $this->assertSame('SYSDBA', $filaOrigen['NICK']);
        $this->assertSame('2080100000053', $filaOrigen['ULINK']);
        $this->assertSame('-2.000000', $filaOrigen['CANTIDAD']);
        $this->assertSame('3.400000', $filaOrigen['PC']);
        $this->assertSame('3.400000', $filaOrigen['PV']);
        $this->assertSame('-6.800000', $filaOrigen['MONTO']);
        $this->assertSame('-6.800000', $filaOrigen['SUBTOTAL']);
        $this->assertSame('0.180000', $filaOrigen['IGV']);
        $this->assertSame('4.500000', $filaOrigen['PU']);
        $this->assertSame('4.500000', $filaOrigen['PU_OR']);
        $this->assertSame(1, $filaOrigen['ESPRODUCTO']);

        // Fila 2: Destino (cantidad positiva)
        $this->assertSame(642956, $filaDestino['NOREG']);
        $this->assertSame(642955, $filaDestino['DUAL']);
        $this->assertSame('TRASLADO DE Ajinomen Gallina 50g', $filaDestino['DETALLE']);
        $this->assertSame('NIU', $filaDestino['UNIDAD']);
        $this->assertSame(30, $filaDestino['TIPO_SESION']);
        $this->assertSame('2080100000054', $filaDestino['ULINK']);
        $this->assertSame('2.000000', $filaDestino['CANTIDAD']);
        $this->assertSame('6.800000', $filaDestino['MONTO']);
        $this->assertSame('6.800000', $filaDestino['SUBTOTAL']);
        $this->assertSame('0.180000', $filaDestino['IGV']);

        // Fila 3: Dif. (CANTIDAD null, MONTO compensa diferencia)
        $this->assertSame(642957, $filaDif['NOREG']);
        $this->assertSame(642955, $filaDif['DUAL']);
        $this->assertSame('Dif. por traslado de productos 2080100000053 a 2080100000054', $filaDif['DETALLE']);
        $this->assertNull($filaDif['UNIDAD']);
        $this->assertSame(30, $filaDif['TIPO_SESION']);
        $this->assertSame('2080100000054', $filaDif['ULINK']);
        $this->assertNull($filaDif['CANTIDAD']);
        $this->assertNull($filaDif['IGV']);
        $this->assertSame('0.000000', $filaDif['MONTO']);
        $this->assertSame('0.000000', $filaDif['SUBTOTAL']);

        foreach ($lineas as $linea) {
            $this->assertArrayNotHasKey('FECHADETALLE', $linea);
            $this->assertArrayNotHasKey('UNIDADPRODUCTO', $linea);
            $this->assertSame(0, $linea['CANCELADO']);
            $this->assertSame(0, $linea['RESTO']);
            $this->assertSame(0, $linea['TURNO']);
            $this->assertSame(0, $linea['ITEM']);
        }
    }

    public function test_fila_dif_cuadra_a_cero_cuando_difiere_el_costo_total(): void
    {
        $origen = ['LINK' => '2080100000001', 'DETALLE' => 'CAJA', 'UNIDAD' => 'BX', 'PC' => '12.00', 'PV' => '12.00', 'PU' => '15.00', 'ESPRODUCTO' => 1];
        $destino = ['LINK' => '2080100000002', 'DETALLE' => 'UNIDAD', 'UNIDAD' => 'NIU', 'PC' => '1.05', 'PV' => '1.05', 'PU' => '1.50', 'ESPRODUCTO' => 1];

        [$filaOrigen, $filaDestino, $filaDif] = RegistrarTraslado::construirLineas(
            $origen,
            $destino,
            '1',
            '12',
            100,
            101,
            102,
            'ABDIAS',
            Carbon::parse('2026-12-17'),
        );

        $this->assertSame('-12.000000', $filaOrigen['MONTO']);
        $this->assertSame('12.600000', $filaDestino['MONTO']);
        $this->assertSame('-0.600000', $filaDif['MONTO']);

        $total = bcadd(bcadd($filaOrigen['MONTO'], $filaDestino['MONTO'], 6), $filaDif['MONTO'], 6);
        $this->assertSame('0.000000', $total);
    }
}
