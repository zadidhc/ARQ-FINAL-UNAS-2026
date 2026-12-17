<?php

namespace Tests\Unit;

use App\Enums\TipoMovimiento;
use App\Services\Almacen\RegistrarSalidaEntrada;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/** Compara las filas generadas contra salidas.xlsx del profesor (NOREG 642953 y 642954). */
class RegistrarSalidaEntradaTest extends TestCase
{
    public function test_salida_merma_igual_al_excel_del_profesor(): void
    {
        $producto = ['LINK' => '2080100000005', 'PRODUCTO' => '7401005914546', 'UNIDAD' => 'NIU', 'PC' => '1.2'];
        $cfg = ['tipo_sesion' => 3, 'turno' => -1, 'tipo_operacion' => 0, 'cuenta_contrapartida' => '5932'];
        $mov = ['turno' => 0, 'largo_detalle' => 64];

        [$a, $b] = RegistrarSalidaEntrada::lineas(TipoMovimiento::Salida, 'Merma', '593109', 'POR CONTEO EN PRODUCTOS', '123456',
            $producto, '4', 642952, 642953, 642954, 'SYSDBA', Carbon::parse('2026-12-16'), $cfg, $mov);

        $this->assertSame(642953, $a['NOREG']);
        $this->assertSame('593109', $a['ULINK']);
        $this->assertSame('4.000000', $a['CANTIDAD']);
        $this->assertSame('4.800000', $a['MONTO']);
        $this->assertSame('Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;', $a['DETALLE']);

        $this->assertSame(642954, $b['NOREG']);
        $this->assertSame('2080100000005', $b['ULINK']);
        $this->assertSame('-4.000000', $b['CANTIDAD']);
        $this->assertSame('-4.800000', $b['MONTO']);
        $this->assertSame('Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059', $b['DETALLE']);

        foreach ([$a, $b] as $f) {
            $this->assertSame(642952, $f['DUAL']);
            $this->assertSame(0, $f['TURNO']);
            $this->assertSame(3, $f['TIPO_SESION']);
            $this->assertNull($f['TIPOOPERACION']);
            $this->assertSame('SYSDBA', $f['NICK']);
            $this->assertSame('7401005914546', $f['PRODUCTO']);
            $this->assertSame('1.200000', $f['PC']);
            $this->assertSame('', $f['RESPONSABLE']);
        }
    }

    public function test_entrada_sobrante_invierte_signos_contra_5932(): void
    {
        $producto = ['LINK' => '2080100000053', 'PRODUCTO' => '7754487002875', 'UNIDAD' => 'NIU', 'PC' => '3.4'];
        $cfg = ['tipo_sesion' => 3, 'turno' => -1, 'tipo_operacion' => 0, 'cuenta_contrapartida' => '5932'];
        $mov = ['turno' => 0, 'largo_detalle' => 64];

        [$a, $b] = RegistrarSalidaEntrada::lineas(TipoMovimiento::Sobrante, 'Sobrantes', '5932', 'AJUSTE', null,
            $producto, '2', 700000, 700001, 700002, 'ADMIN', Carbon::parse('2026-12-17'), $cfg, $mov);

        $this->assertSame(700001, $a['NOREG']);
        $this->assertSame('5932', $a['ULINK']);
        $this->assertSame('-2.000000', $a['CANTIDAD']);
        $this->assertSame('-6.800000', $a['MONTO']);

        $this->assertSame(700002, $b['NOREG']);
        $this->assertSame('2080100000053', $b['ULINK']);
        $this->assertSame('2.000000', $b['CANTIDAD']);
        $this->assertSame('6.800000', $b['MONTO']);
        $this->assertSame(700000, $b['DUAL']);
        $this->assertSame(0, $b['TURNO']);
        $this->assertNull($b['TIPOOPERACION']);
    }
}