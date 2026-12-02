<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/visita/backend_visita/comun_visita.php';

final class FechaActualVisitaTest extends TestCase
{
    public function testDevuelveFechaConFormatoYZonaHorariaDeSantiago(): void
    {
        $zona = new DateTimeZone('America/Santiago');
        $inicio = new DateTimeImmutable('now', $zona);
        $valor = fechaActualVisita();
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $valor, $zona);
        $fin = new DateTimeImmutable('now', $zona);

        self::assertInstanceOf(DateTimeImmutable::class, $fecha);
        self::assertSame($valor, $fecha->format('Y-m-d H:i:s'));
        self::assertGreaterThanOrEqual($inicio->getTimestamp(), $fecha->getTimestamp());
        self::assertLessThanOrEqual($fin->getTimestamp(), $fecha->getTimestamp());
    }
}
