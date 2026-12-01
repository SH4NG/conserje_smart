<?php
require_once dirname(__DIR__, 7) . '/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/acceso_usuario.php';
iniciarSesionAcceso();

if (!isset($vistaInfraestructuraConserje) || !is_string($vistaInfraestructuraConserje)) {
    http_response_code(404);
    exit;
}

if (($_SESSION['estado'] ?? '') !== 'sesion_iniciada' || ($_SESSION['rol_usuario'] ?? '') !== 'conserje') {
    header('Location: ' . rutaPanelUsuario());
    exit;
}

$vistasInfraestructura = [
    'departamentos' => ['Departamento', 'Torres, departamentos y residentes'],
    'oficinas' => ['Oficinas', 'Oficinas registradas en el condominio'],
    'estacionamientos' => ['Estacionamientos', 'Estacionamientos y departamentos asociados'],
    'espacios_comunes' => ['Espacios comunes', 'Espacios compartidos del condominio']
];

if (!isset($vistasInfraestructura[$vistaInfraestructuraConserje])) {
    http_response_code(404);
    exit;
}

[$tituloInfraestructura, $descripcionInfraestructura] = $vistasInfraestructura[$vistaInfraestructuraConserje];
$raizProyecto = dirname(__DIR__, 7);
$rutaCssInfraestructura = $raizProyecto . '/conserje-smart-frontend/css/programa/conserje/inicio_conserje/modulos/infraestructura/infraestructura_conserje.css';
$rutaJsInfraestructura = $raizProyecto . '/conserje-smart-frontend/js/programa/conserje/inicio_conserje/modulos/infraestructura/infraestructura_conserje.js';
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#e5ba31">
    <title><?= htmlspecialchars($tituloInfraestructura, ENT_QUOTES, 'UTF-8'); ?> | Conserje Smart</title>
    <link rel="icon" type="image/png" href="/conserje_smart/conserje-smart-frontend/imagenes/favicon/icono_conserje_smart.png">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/cabecera/cabecera.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/inicio_conserje.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/barra_lateral/barra_lateral.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/navegacion_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/logo_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/contactos_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/creado_por_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/modulos/infraestructura/infraestructura_conserje.css?v=<?= filemtime($rutaCssInfraestructura); ?>">
</head>
<body>
    <?php include __DIR__ . '/../../../../cabecera/cabecera.php'; ?>

    <div class="contenedor_contenido" id="contenedor_contenido">
        <aside class="contenedor_barra_lateral" id="contenedor_barra_lateral">
            <?php include __DIR__ . '/../../barra_lateral/barra_lateral.php'; ?>
        </aside>

        <main class="contenedor_inicio_contenido contenido_infraestructura_conserje" id="contenido_infraestructura_conserje" data-tipo-infraestructura="<?= htmlspecialchars($vistaInfraestructuraConserje, ENT_QUOTES, 'UTF-8'); ?>">
            <section class="encabezado_infraestructura_conserje">
                <span class="etiqueta_infraestructura_conserje">Infraestructura del condominio</span>
                <h1><?= htmlspecialchars($tituloInfraestructura, ENT_QUOTES, 'UTF-8'); ?></h1>
                <p><?= htmlspecialchars($descripcionInfraestructura, ENT_QUOTES, 'UTF-8'); ?></p>
            </section>

            <form class="busqueda_infraestructura_conserje" id="busqueda_infraestructura_conserje" role="search">
                <label for="texto_busqueda_infraestructura_conserje">Buscar <?= htmlspecialchars(strtolower($tituloInfraestructura), ENT_QUOTES, 'UTF-8'); ?></label>
                <div class="controles_busqueda_infraestructura_conserje">
                    <input id="texto_busqueda_infraestructura_conserje" name="buscar" type="search" maxlength="120" autocomplete="off" placeholder="Escribe para buscar">
                    <button class="boton_infraestructura_conserje" type="submit">Buscar</button>
                    <button class="boton_infraestructura_conserje boton_secundario_infraestructura_conserje" id="actualizar_infraestructura_conserje" type="button">Actualizar</button>
                </div>
            </form>

            <p class="estado_infraestructura_conserje" id="estado_infraestructura_conserje" role="status" aria-live="polite">Cargando información...</p>
            <div class="lista_infraestructura_conserje" id="lista_infraestructura_conserje" aria-busy="true"></div>
            <nav class="paginacion_infraestructura_conserje" id="paginacion_infraestructura_conserje" aria-label="Paginación de resultados">
                <button class="boton_infraestructura_conserje boton_secundario_infraestructura_conserje" id="anterior_infraestructura_conserje" type="button" disabled>Anterior</button>
                <span id="pagina_infraestructura_conserje">Página 1</span>
                <button class="boton_infraestructura_conserje boton_secundario_infraestructura_conserje" id="siguiente_infraestructura_conserje" type="button" disabled>Siguiente</button>
            </nav>
        </main>
    </div>

    <?php include __DIR__ . '/../../pie_pagina/pie_pagina.php'; ?>
    <script defer src="/conserje_smart/conserje-smart-frontend/js/programa/conserje/inicio_conserje/modulos/infraestructura/infraestructura_conserje.js?v=<?= filemtime($rutaJsInfraestructura); ?>"></script>
</body>
</html>
