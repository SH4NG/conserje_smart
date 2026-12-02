<?php

use PHPUnit\Framework\TestCase;

abstract class IntegrationTestCase extends TestCase
{
    protected ?PDO $bd = null;

    protected function setUp(): void
    {
        parent::setUp();

        $host = trim((string) getenv('TEST_SUPABASE_DB_HOST'));
        $puerto = filter_var(
            getenv('TEST_SUPABASE_DB_PORT') ?: '5432',
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );
        $baseDatos = trim((string) getenv('TEST_SUPABASE_DB_NAME'));
        $usuario = trim((string) getenv('TEST_SUPABASE_DB_USER'));
        $contrasena = (string) getenv('TEST_SUPABASE_DB_PASSWORD');
        $referenciaProyecto = trim((string) getenv('TEST_SUPABASE_PROJECT_REF'));
        $confirmacion = (string) getenv('TEST_DB_CONFIRMATION');

        if (
            $host === '' ||
            $puerto === false ||
            $baseDatos === '' ||
            $usuario === '' ||
            $contrasena === '' ||
            $referenciaProyecto === '' ||
            $confirmacion === ''
        ) {
            self::markTestSkipped('Configura las variables TEST_SUPABASE_DB_* para ejecutar pruebas de integracion.');
        }

        if ($confirmacion !== 'conserje_smart_test') {
            throw new RuntimeException('TEST_DB_CONFIRMATION debe ser exactamente conserje_smart_test.');
        }

        if (
            strpos($host, $referenciaProyecto) === false &&
            strpos($usuario, $referenciaProyecto) === false
        ) {
            throw new RuntimeException('El host o usuario de PostgreSQL no coincide con TEST_SUPABASE_PROJECT_REF.');
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
            $host,
            $puerto,
            $baseDatos
        );

        $this->bd = new PDO($dsn, $usuario, $contrasena, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);

        $this->comprobarEsquema();
        $this->bd->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->bd instanceof PDO && $this->bd->inTransaction()) {
            $this->bd->rollBack();
        }

        $this->bd = null;
        parent::tearDown();
    }

    protected function crearCondominio(): int
    {
        $consulta = $this->bd->prepare(
            'INSERT INTO public.condominio (nombre_condominio) VALUES (?) RETURNING id_condominio'
        );
        $consulta->execute(['Condominio QA ' . bin2hex(random_bytes(5))]);
        return (int) $consulta->fetchColumn();
    }

    protected function crearUsuario(int $idCondominio): int
    {
        $consulta = $this->bd->prepare(
            'INSERT INTO public.usuario
                (id_condominio_fk, nombre_usuario, apellido_usuario, rol_usuario)
             VALUES (?, ?, ?, ?)
             RETURNING id_usuario'
        );
        $consulta->execute([$idCondominio, 'Usuario', bin2hex(random_bytes(4)), 'conserje']);
        return (int) $consulta->fetchColumn();
    }

    protected function crearTorre(int $idCondominio): int
    {
        $consulta = $this->bd->prepare(
            'INSERT INTO public.torre
                (id_condominio_fk, nombre, piso_inicial, cantidad_pisos)
             VALUES (?, ?, 1, 10)
             RETURNING id_torre'
        );
        $consulta->execute([$idCondominio, 'Torre QA ' . bin2hex(random_bytes(4))]);
        return (int) $consulta->fetchColumn();
    }

    protected function crearDepartamento(int $idCondominio, int $idTorre): int
    {
        $consulta = $this->bd->prepare(
            'INSERT INTO public.departamento
                (id_condominio_fk, id_torre_fk, numero_departamento, torre_departamento, piso_departamento)
             VALUES (?, ?, ?, ?, 1)
             RETURNING id_departamento'
        );
        $numero = (string) random_int(100, 99999);
        $consulta->execute([$idCondominio, $idTorre, $numero, 'QA']);
        return (int) $consulta->fetchColumn();
    }

    private function comprobarEsquema(): void
    {
        $tablas = [
            'condominio', 'usuario', 'torre', 'departamento',
            'residente', 'estacionamiento', 'oficina', 'espacio_comun',
            'visita', 'paquete'
        ];

        foreach ($tablas as $tabla) {
            $comprobar = $this->bd->query(
                "SELECT c.relrowsecurity
                 FROM pg_class c
                 INNER JOIN pg_namespace n ON n.oid = c.relnamespace
                 WHERE n.nspname = 'public'
                   AND c.relname = " . $this->bd->quote($tabla) . "
                   AND c.relkind = 'r'"
            );
            $rlsHabilitado = $comprobar->fetchColumn();
            if ($rlsHabilitado === false) {
                throw new RuntimeException('Falta la tabla requerida public.' . $tabla . '.');
            }
            if ($rlsHabilitado !== true && $rlsHabilitado !== 't' && $rlsHabilitado !== '1') {
                throw new RuntimeException('RLS no está habilitado en public.' . $tabla . '.');
            }
        }
    }
}
