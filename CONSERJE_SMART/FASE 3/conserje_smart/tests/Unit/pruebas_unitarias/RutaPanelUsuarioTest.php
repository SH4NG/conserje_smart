<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/acceso_usuario.php';

final class RutaPanelUsuarioTest extends TestCase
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

    /**
     * @dataProvider rolesAutorizados
     */
    public function testSeleccionaElPanelCorrespondienteAlRol(string $rol, string $panel): void
    {
        $_SESSION = [
            'estado' => 'sesion_iniciada',
            'rol_usuario' => $rol
        ];

        self::assertSame(
            '/conserje_smart/conserje-smart-frontend/php/programa/' . $panel,
            rutaPanelUsuario()
        );
    }

    public static function rolesAutorizados(): array
    {
        return [
            'administrador' => ['admin', 'admin/inicio_admin/inicio_admin.php'],
            'conserje' => ['conserje', 'conserje/inicio_conserje/inicio_conserje.php'],
            'residente' => ['residente', 'residente/inicio_residente/inicio_residente.php']
        ];
    }

    /**
     * @dataProvider sesionesNoAutorizadas
     */
    public function testRedirigeAlInicioDeSesionSiNoHayRolValido(array $sesion): void
    {
        $_SESSION = $sesion;

        self::assertSame(
            '/conserje_smart/conserje-smart-frontend/php/inicio_sesion/inicio_sesion.php',
            rutaPanelUsuario()
        );
    }

    public static function sesionesNoAutorizadas(): array
    {
        return [
            'sesion vacia' => [[]],
            'sesion sin autenticar' => [[
                'estado' => 'cerrada',
                'rol_usuario' => 'admin'
            ]],
            'rol desconocido' => [[
                'estado' => 'sesion_iniciada',
                'rol_usuario' => 'invitado'
            ]]
        ];
    }
}
