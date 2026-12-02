<?php

require_once __DIR__ . '/IntegrationTestCase.php';

final class VisitaPersistenceIntegrationTest extends IntegrationTestCase
{
    public function testGuardaUnaVisitaAsociadaAlCondominioDepartamentoYConserje(): void
    {
        $idCondominio = $this->crearCondominio();
        $idUsuario = $this->crearUsuario($idCondominio);
        $idTorre = $this->crearTorre($idCondominio);
        $idDepartamento = $this->crearDepartamento($idCondominio, $idTorre);

        $insertar = $this->bd->prepare(
            'INSERT INTO public.visita
                (id_condominio_fk, id_usuario_fk, id_departamento_fk,
                 nombre_visitante, rut_visitante, motivo_visita, fecha_hora_ingreso)
             VALUES (?, ?, ?, ?, ?, ?, timezone(\'America/Santiago\', now()))
             RETURNING id_visita'
        );
        $insertar->execute([
            $idCondominio,
            $idUsuario,
            $idDepartamento,
            'Visitante QA',
            '12.345.678-5',
            'Prueba de integración'
        ]);
        $idVisita = (int) $insertar->fetchColumn();

        $consulta = $this->bd->prepare(
            'SELECT id_condominio_fk, id_usuario_fk, id_departamento_fk, nombre_visitante
             FROM public.visita WHERE id_visita = ?'
        );
        $consulta->execute([$idVisita]);
        $visita = $consulta->fetch();

        self::assertIsArray($visita);
        self::assertSame($idCondominio, (int) $visita['id_condominio_fk']);
        self::assertSame($idUsuario, (int) $visita['id_usuario_fk']);
        self::assertSame($idDepartamento, (int) $visita['id_departamento_fk']);
        self::assertSame('Visitante QA', $visita['nombre_visitante']);
    }

    public function testRechazaVisitaEnDepartamentoDeOtroCondominio(): void
    {
        $condominioA = $this->crearCondominio();
        $condominioB = $this->crearCondominio();
        $usuarioB = $this->crearUsuario($condominioB);
        $torreA = $this->crearTorre($condominioA);
        $departamentoA = $this->crearDepartamento($condominioA, $torreA);

        try {
            $consulta = $this->bd->prepare(
                'INSERT INTO public.visita
                    (id_condominio_fk, id_usuario_fk, id_departamento_fk,
                     nombre_visitante, rut_visitante, motivo_visita, fecha_hora_ingreso)
                 VALUES (?, ?, ?, ?, ?, ?, timezone(\'America/Santiago\', now()))'
            );
            $consulta->execute([
                $condominioB,
                $usuarioB,
                $departamentoA,
                'Visitante QA',
                '12.345.678-5',
                'Prueba de aislamiento'
            ]);
            self::fail('La base aceptó una visita para un departamento de otro condominio.');
        } catch (PDOException $error) {
            self::assertSame('23503', $error->errorInfo[0] ?? (string) $error->getCode());
        }
    }
}
