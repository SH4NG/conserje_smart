<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/admin/inicio_admin/modulos/autorizaciones/backend_autorizaciones/comun_admin.php';

final class EnteroAdminTest extends TestCase
{
    /**
     * @dataProvider valoresPositivos
     */
    public function testAceptaIdentificadoresEnterosPositivos($entrada, int $esperado): void
    {
        self::assertSame($esperado, enteroAdmin($entrada));
    }

    public static function valoresPositivos(): array
    {
        return [
            'entero' => [6, 6],
            'cadena numerica' => ['17', 17]
        ];
    }

    /**
     * @dataProvider valoresInvalidos
     */
    public function testRechazaIdentificadoresInvalidos($entrada): void
    {
        self::assertNull(enteroAdmin($entrada));
    }

    public static function valoresInvalidos(): array
    {
        return [
            'nulo' => [null],
            'cero' => [0],
            'negativo' => [-1],
            'decimal' => ['3.4'],
            'texto' => ['torre']
        ];
    }
}
