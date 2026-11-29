<?php
// TITULO 1 INICIAR LA SESION DE ACCESO
function iniciarSesionAcceso(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// TITULO 2 DEFINIR EL PANEL SEGUN EL ROL AUTENTICADO
function rutaPanelUsuario(): string
{
    $paneles = [
        'admin' => 'admin/inicio_admin/inicio_admin.php',
        'conserje' => 'conserje/inicio_conserje/inicio_conserje.php',
        'residente' => 'residente/inicio_residente/inicio_residente.php'
    ];
    $rol = $_SESSION['rol_usuario'] ?? '';
    if (($_SESSION['estado'] ?? '') !== 'sesion_iniciada' || !is_string($rol) || !isset($paneles[$rol])) {
        return '/conserje_smart/conserje-smart-frontend/php/inicio_sesion/inicio_sesion.php';
    }
    return '/conserje_smart/conserje-smart-frontend/php/programa/' . $paneles[$rol];
}

// TITULO 3 ABRIR EL PANEL O LA GENERACION DE CODIGOS
function abrirAccesoUsuario(): void
{
    iniciarSesionAcceso();
    header('Cache-Control: no-store');
    if (($_SESSION['estado'] ?? '') !== 'sesion_iniciada') {
        return;
    }
    $destino = rutaPanelUsuario();
    if (($_GET['respaldo'] ?? '') === '1') {
        $destino = '/conserje_smart/conserje-smart-frontend/php/inicio_sesion/recuperacion.php?modo=codigos';
    }
    if ($destino !== '/conserje_smart/conserje-smart-frontend/php/inicio_sesion/inicio_sesion.php') {
        header('Location: ' . $destino);
        exit;
    }
}
