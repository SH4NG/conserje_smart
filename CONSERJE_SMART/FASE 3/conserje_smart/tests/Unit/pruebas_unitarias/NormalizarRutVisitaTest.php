<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/visita/backend_visita/validar_rut_visita.php';

final class NormalizarRutVisitaTest extends TestCase
{
    /**
     * @dataProvider rutsValidos
     */
    public function testNormalizaRutsValidos(string $entrada, string $esperado): void
    {
        self::assertSame($esperado, normalizarRutVisita($entrada));
    }

    public static function rutsValidos(): array
    {
        return [
            'rut sin puntos' => ['12345678-5', '12.345.678-5'],
            'rut con puntos' => ['12.345.678-5', '12.345.678-5'],
            'rut separado por espacios' => ['12 345 678 5', '12.345.678-5'],
            'digito k en minuscula' => ['6-k', '6-K'],
            'cuerpo con ceros iniciales' => ['0000001-9', '1-9']
        ];
    }

    /**
     * @dataProvider rutsInvalidos
     */
    public function testRechazaRutsInvalidos(string $entrada): void
    {
        self::assertNull(normalizarRutVisita($entrada));
    }

    public static function rutsInvalidos(): array
    {
        return [
            'texto' => ['texto-no-valido'],
            'vacio' => [''],
            'cuerpo cero' => ['0-0'],
            'digito verificador incorrecto' => ['12.345.678-0'],
            'cuerpo demasiado largo' => ['123456789-1']
        ];
    }
}