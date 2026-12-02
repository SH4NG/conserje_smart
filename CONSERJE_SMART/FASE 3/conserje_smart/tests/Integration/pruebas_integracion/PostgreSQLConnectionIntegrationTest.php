<?php

require_once __DIR__ . '/IntegrationTestCase.php';

final class PostgreSQLConnectionIntegrationTest extends IntegrationTestCase
{
    public function testConectaAlProyectoDePruebas(): void
    {
        $resultado = $this->bd->query('SELECT current_database() AS base, current_user AS usuario')->fetch();

        self::assertSame(getenv('TEST_SUPABASE_DB_NAME'), $resultado['base']);
        self::assertNotSame('', $resultado['usuario']);
    }
}
