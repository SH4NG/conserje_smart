<?php

require_once __DIR__ . '/IntegrationTestCase.php';

final class InfraestructuraConstraintsIntegrationTest extends IntegrationTestCase
{
    public function testRechazaResidenteAsociadoAUnDepartamentoDeOtroCondominio(): void
    {
        $condominioA = $this->crearCondominio();
        $condominioB = $this->crearCondominio();
        $torreA = $this->crearTorre($condominioA);
        $departamentoA = $this->crearDepartamento($condominioA, $torreA);

        try {
            $consulta = $this->bd->prepare(
                'INSERT INTO public.residente
                    (id_condominio_fk, id_departamento_fk, rut_residente,
                     nombre_residente, apellido_residente, tipo_residente)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $consulta->execute([
                $condominioB,
                $departamentoA,
                'QA-' . bin2hex(random_bytes(4)),
                'Residente',
                'Prueba',
                'propietario'
            ]);
            self::fail('La base aceptó un residente asociado a un departamento de otro condominio.');
        } catch (PDOException $error) {
            self::assertSame('23503', $error->errorInfo[0] ?? (string) $error->getCode());
        }
    }

    public function testNoPermiteDosArrendatariosActivosEnElMismoDepartamento(): void
    {
        $idCondominio = $this->crearCondominio();
        $idTorre = $this->crearTorre($idCondominio);
        $idDepartamento = $this->crearDepartamento($idCondominio, $idTorre);
        $insertar = $this->bd->prepare(
            'INSERT INTO public.residente
                (id_condominio_fk, id_departamento_fk, rut_residente,
                 nombre_residente, apellido_residente, tipo_residente)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertar->execute([
            $idCondominio,
            $idDepartamento,
            'QA-' . bin2hex(random_bytes(4)),
            'Primer',
            'Arrendatario',
            'arrendatario'
        ]);

        try {
            $insertar->execute([
                $idCondominio,
                $idDepartamento,
                'QA-' . bin2hex(random_bytes(4)),
                'Segundo',
                'Arrendatario',
                'arrendatario'
            ]);
            self::fail('La base aceptó dos arrendatarios activos para el mismo departamento.');
        } catch (PDOException $error) {
            self::assertSame('23505', $error->errorInfo[0] ?? (string) $error->getCode());
        }
    }
}
