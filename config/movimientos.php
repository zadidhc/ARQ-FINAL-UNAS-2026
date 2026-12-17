<?php

/*
| Entradas y salidas de productos (pantalla /movimientos).
| Valores tomados de salidas.xlsx del profesor. Lo marcado PENDIENTE no tiene ejemplo oficial.
*/
return [
    'turno' => 0,            // 0 = Mañana (salidas.xlsx)
    'largo_detalle' => 64,   // salidas.xlsx: DETALLE cortado a 64 caracteres
    'columna_precio' => env('MOV_COLUMNA_PRECIO', 'PU'), // columna de CUENTAS con el PU de venta (ver DDL de CUENTAS)
    'motivos' => [
        'salida' => ['Merma' => '593109', 'Salidas' => '5932'],
        'entrada' => ['Sobrantes' => '5932'], // PENDIENTE: confirmar con el profesor
    ],
];