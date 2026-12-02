<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/admin/inicio_admin/modulos/autorizaciones/backend_autorizaciones/comun_admin.php';

final class VersionesInfraestructuraAdminTest extends TestCase
{
    public function testVersionInfraestructuraEsDeterministaYNoDependeDeSuPropiaVersion(): void
    {
        $fila = ['id' => 7, 'identificador' => 'E-01', 'version' => 'anterior'];
        $version = versionInfraAdmin($fila);
        $fila['version'] = 'otra';

        self::assertSame($version, versionInfraAdmin($fila));
    }

    public function testVersionInfraestructuraCambiaCuandoCambianLosDatos(): void
    {
        $fila = ['id' => 7, 'identificador' => 'E-01'];
        $versionOriginal = versionInfraAdmin($fila);
        $fila['identificador'] = 'E-02';

        self::assertNotSame($versionOriginal, versionInfraAdmin($fila));
    }

    public function testVersionBitacoraEsDeterministaYNoDependeDeSuPropiaVersion(): void
    {
        $fila = ['id' => 3, 'titulo' => 'Novedad de prueba', 'version' => 'anterior'];
        $version = versionBitacoraAdmin($fila);
        $fila['version'] = 'otra';

        self::assertSame($version, versionBitacoraAdmin($fila));
    }

    public function testVersionBitacoraCambiaCuandoCambianLosDatos(): void
    {
        $fila = ['id' => 3, 'titulo' => 'Novedad de prueba'];
        $versionOriginal = versionBitacoraAdmin($fila);
        $fila['titulo'] = 'Novedad actualizada';

        self::assertNotSame($versionOriginal, versionBitacoraAdmin($fila));
    }
}
