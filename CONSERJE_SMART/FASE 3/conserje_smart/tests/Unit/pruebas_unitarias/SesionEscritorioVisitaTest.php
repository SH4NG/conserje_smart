<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/visita/backend_visita/comun_visita.php';

final class SesionEscritorioVisitaTest extends TestCase
{
    private array $sesionAnterior = [];

    protected function setUp(): void
    {
        $this->sesionAnterior = $_SESSION ?? [];
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->sesionAnterior;
    }

    public function testDevuelveIdentidadParaConserjeAutenticado(): void
    {
        $_SESSION = [
            'estado' => 'sesion_iniciada',
            'rol_usuario' => 'conserje',
            'id_usuario' => '12',
            'id_condominio_fk' => '4'
        ];

        self::assertSame([
            'id_usuario' => 12,
            'id_condominio' => 4,
            'movil' => false
        ], sesionEscritorioVisita());
    }

    /**
     * @dataProvider sesionesNoAutorizadas
     */
    public function testRechazaSesionesNoAutorizadas(array $sesion): void
    {
        $_SESSION = $sesion;

        self::assertNull(sesionEscritorioVisita());
    }

    public static function sesionesNoAutorizadas(): array
    {
        return [
            'sesion no iniciada' => [[
                'estado' => 'pendiente',
                'rol_usuario' => 'conserje',
                'id_usuario' => 12,
                'id_condominio_fk' => 4
            ]],
            'rol diferente' => [[
                'estado' => 'sesion_iniciada',
                'rol_usuario' => 'admin',
                'id_usuario' => 12,
                'id_condominio_fk' => 4
            ]],
            'usuario ausente' => [[
                'estado' => 'sesion_iniciada',
                'rol_usuario' => 'conserje',
                'id_condominio_fk' => 4
            ]],
            'condominio invalido' => [[
                'estado' => 'sesion_iniciada',
                'rol_usuario' => 'conserje',
                'id_usuario' => 12,
                'id_condominio_fk' => 0
            ]]
        ];
    }
}
