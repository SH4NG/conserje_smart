<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitácora del condominio | Conserje Smart</title>
    <link rel="icon" type="image/png" href="/conserje_smart/conserje-smart-frontend/imagenes/favicon/icono_conserje_smart.png">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/cabecera/cabecera.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/navegacion_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/logo_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/contactos_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/creado_por_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/modulos/bitacora/novedades.css?v=<?= filemtime(dirname(__DIR__, 6) . '/css/programa/conserje/inicio_conserje/modulos/bitacora/novedades.css'); ?>">
</head>
<body class="pagina_listado_bitacora">

    <!-- TITULO 1 CABECERA DE SESION -->
    <?php include __DIR__ . '/../../../../cabecera/cabecera.php'; ?>

    <!-- TITULO 2 CONTENIDO DE NOVEDADES -->
    <main class="pagina_novedades" id="pagina_novedades">
        <!-- TITULO 3 ENCABEZADO NOVEDADES -->
        <header class="encabezado_novedades">
            <h1>Bitácora del condominio</h1>
            <a class="volver_bitacora" href="bitacora.php">
                <span aria-hidden="true">←</span> Volver a ingresar novedad
            </a>
        </header>

        <!-- TITULO 4 CONTROLES NOVEDADES -->
        <div class="controles_novedades">
            <p class="estado_lista_novedades" id="estado_lista_novedades" role="status"></p>
            <button class="actualizar_novedades" id="actualizar_novedades" type="button" aria-controls="novedades" hidden>
                Actualizar
            </button>
        </div>

        <!-- TITULO 5 NOVEDADES -->
        <section class="novedades" id="novedades" aria-label="Novedades del condominio"></section>
        <noscript>Activa JavaScript para consultar las novedades del condominio.</noscript>
    </main>

    <!-- TITULO 6 PIE DE PAGINA -->
    <?php include __DIR__ . '/../../pie_pagina/pie_pagina.php'; ?>

    <script src="/conserje_smart/conserje-smart-frontend/js/programa/conserje/inicio_conserje/modulos/bitacora/novedades.js?v=<?= filemtime(dirname(__DIR__, 6) . '/js/programa/conserje/inicio_conserje/modulos/bitacora/novedades.js'); ?>"></script>
</body>
</html>