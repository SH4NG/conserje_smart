<?php

require_once __DIR__ . '/IntegrationTestCase.php';
require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/paqueteria/consultas_paquete.php';

final class PaqueteriaIntegrationTest extends IntegrationTestCase
{
    public function testListaPaquetesPorEstadoYNoMezclaCondominios(): void
    {
        $condominioA = $this->crearCondominio();
        $condominioB = $this->crearCondominio();
        $usuarioA = $this->crearUsuario($condominioA);
        $usuarioB = $this->crearUsuario($condominioB);
        $torreA = $this->crearTorre($condominioA);
        $torreB = $this->crearTorre($condominioB);
        $departamentoA = $this->crearDepartamento($condominioA, $torreA);
        $departamentoB = $this->crearDepartamento($condominioB, $torreB);

        $this->insertarPaquete($condominioA, $departamentoA, $usuarioA, 'Pendiente', null, null);
        $this->insertarPaquete($condominioA, $departamentoA, $usuarioA, 'Retirado', '2026-12-01 10:00:00', null);
        $this->insertarPaquete($condominioA, $departamentoA, $usuarioA, 'Retirado', '2026-10-01 10:00:00', '2026-11-02 10:00:00');
        $this->insertarPaquete($condominioB, $departamentoB, $usuarioB, 'Pendiente', null, null);

        $resultado = obtenerDatosPaqueteria($this->bd, $condominioA, '', '');

        self::assertCount(1, $resultado['paquetes_pendientes']);
        self::assertCount(1, $resultado['paquetes_retirados']);
        self::assertCount(1, $resultado['paquetes_historial']);
        self::assertCount(1, $resultado['departamentos']);
        self::assertSame($departamentoA, (int) $resultado['paquetes_pendientes'][0]['id_departamento_fk']);
    }

    public function testFiltraHistorialPorMesYAnioDeRetiro(): void
    {
        $idCondominio = $this->crearCondominio();
        $idUsuario = $this->crearUsuario($idCondominio);
        $idTorre = $this->crearTorre($idCondominio);
        $idDepartamento = $this->crearDepartamento($idCondominio, $idTorre);

        $this->insertarPaquete($idCondominio, $idDepartamento, $idUsuario, 'Retirado', '2026-04-15 10:00:00', null);
        $this->insertarPaquete($idCondominio, $idDepartamento, $idUsuario, 'Retirado', '2026-05-15 10:00:00', null);

        $resultado = obtenerDatosPaqueteria($this->bd, $idCondominio, '4', '2026');

        self::assertCount(1, $resultado['paquetes_historial']);
        self::assertSame(
            '2026-04-15 10:00:00',
            $resultado['paquetes_historial'][0]['fecha_retiro']
        );
    }

    private function insertarPaquete(
        int $idCondominio,
        int $idDepartamento,
        int $idUsuario,
        string $estado,
        ?string $fechaRetiro,
        ?string $fechaEliminacion
    ): void {
        $consulta = $this->bd->prepare(
            'INSERT INTO public.paquete
                (id_condominio_fk, id_departamento_fk, id_usuario_fk,
                 empresa_envio, codigo_seguimiento, descripcion_paquete,
                 estado_paquete, fecha_recepcion, fecha_retiro, fecha_eliminacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, timezone(\'UTC\', now()), ?, ?)'
        );
        $consulta->execute([
            $idCondominio,
            $idDepartamento,
            $idUsuario,
            'Courier QA',
            'QA-' . bin2hex(random_bytes(4)),
            'Paquete de integración',
            $estado,
            $fechaRetiro,
            $fechaEliminacion
        ]);
    }
}
