<?php

namespace App\Services\Auth;

/**
 * Réplica exacta del algoritmo encriptasimple2 de cifrado.pas.
 */
class CifradoLegacy
{
    /**
     * Tabla de sustitución carácter a carácter (ASCII 48..126).
     *
     * @var array<string, string>
     */
    private const MAPA_ENCRIPTACION = [
        '0' => 'M',
        '1' => 'j',
        '2' => 'y',
        '3' => 'J',
        '4' => '^',
        '5' => 'v',
        '6' => '=',
        '7' => 'q',
        '8' => 'g',
        '9' => 'e',
        ':' => 'w',
        ';' => '/',
        '<' => 'p',
        '=' => 'X',
        '>' => '`',
        '?' => '{',
        '@' => 'b',
        'A' => '?',
        'B' => 'H',
        'C' => 'x',
        'D' => '\\',
        'E' => '4',
        'F' => '8',
        'G' => ']',
        'H' => '[',
        'I' => 'l',
        'J' => 'f',
        'K' => '<',
        'L' => 'R',
        'M' => 'z',
        'N' => 'U',
        'O' => 'd',
        'P' => '}',
        'Q' => 'W',
        'R' => 'a',
        'S' => 'o',
        'T' => 'u',
        'U' => 'V',
        'V' => '|',
        'W' => '~',
        'X' => '2',
        'Y' => 'T',
        'Z' => '5',
        '[' => '>',
        '\\' => 'Q',
        ']' => 'I',
        '^' => '1',
        '_' => 'B',
        '`' => 'C',
        'a' => '6',
        'b' => '_',
        'c' => ':',
        'd' => 'N',
        'e' => 'L',
        'f' => 'F',
        'g' => 'O',
        'h' => '3',
        'i' => '0',
        'j' => 'D',
        'k' => 'K',
        'l' => 'h',
        'm' => '7',
        'n' => ';',
        'o' => 'k',
        'p' => 'c',
        'q' => 'Z',
        'r' => '9',
        's' => 'A',
        't' => 'r',
        'u' => 's',
        'v' => 't',
        'w' => 'G',
        'x' => 'P',
        'y' => 'i',
        'z' => 'm',
        '{' => '@',
        '|' => 'Y',
        '}' => 'S',
        '~' => 'E',
    ];

    /**
     * Cifra una cadena replicando exactamente encriptasimple2(S).
     */
    public function cifrar(string $texto): string
    {
        $longitud = strlen($texto);
        $resultado = '';

        for ($i = 0; $i < $longitud; $i++) {
            $caracter = $texto[$i];
            $resultado .= self::MAPA_ENCRIPTACION[$caracter] ?? $caracter;
        }

        return $resultado;
    }

    /**
     * Compara en tiempo constante la contraseña ingresada cifrada contra
     * la almacenada en FBUSERSV4.CLAVE sin espacios finales.
     */
    public function verificar(string $textoPlano, string $claveAlmacenada): bool
    {
        $esperada = rtrim($claveAlmacenada, ' ');

        if ($textoPlano === '' || $esperada === '') {
            return false;
        }

        return hash_equals($esperada, $this->cifrar($textoPlano));
    }
}

