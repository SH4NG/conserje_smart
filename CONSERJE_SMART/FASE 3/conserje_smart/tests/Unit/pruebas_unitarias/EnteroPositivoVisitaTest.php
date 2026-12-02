<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/visita/backend_visita/comun_visita.php';

final class EnteroPositivoVisitaTest extends TestCase
{
    /**
     * @dataProvider valoresPositivos
     */
    public function testAceptaEnterosPositivos($entrada, int $esperado): void
    {
        self::assertSame($esperado, enteroPositivoVisita($entrada));
    }

    public static function valoresPositivos(): array
    {
        return [
            'entero' => [8, 8],
            'cadena numerica' => ['42', 42],
            'limite minimo' => ['1', 1]
        ];
    }

    /**
     * @dataProvider valoresInvalidos
     */
    public function testRechazaValoresQueNoSonEnterosPositivos($entrada): void
    {
        self::assertNull(enteroPositivoVisita($entrada));
    }

    public static function valoresInvalidos(): array
    {
        return [
            'nulo' => [null],
            'cero entero' => [0],
            'cero como texto' => ['0'],
            'negativo' => [-3],
            'decimal' => ['1.5'],
            'texto' => ['departamento']
        ];
    }
}
