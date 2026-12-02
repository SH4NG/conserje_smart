<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/admin/inicio_admin/modulos/autorizaciones/backend_autorizaciones/comun_admin.php';

final class PisoInfraAdminTest extends TestCase
{
    public function testAceptaElPrimerPisoConfigurado(): void
    {
        $torre = ['piso_inicial' => 1, 'cantidad_pisos' => 5];

        self::assertSame(1, pisoInfraAdmin($torre, '1'));
    }

    public function testAceptaElUltimoPisoConfigurado(): void
    {
        $torre = ['piso_inicial' => 1, 'cantidad_pisos' => 5];

        self::assertSame(5, pisoInfraAdmin($torre, 5));
    }

    public function testAceptaRangosQueComienzanEnUnPisoNegativo(): void
    {
        $torre = ['piso_inicial' => -2, 'cantidad_pisos' => 4];

        self::assertSame(-2, pisoInfraAdmin($torre, -2));
        self::assertSame(1, pisoInfraAdmin($torre, 1));
    }
}
