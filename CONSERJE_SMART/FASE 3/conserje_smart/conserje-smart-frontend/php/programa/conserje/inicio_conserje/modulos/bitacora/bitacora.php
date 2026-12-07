<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- TITULO 1 METADATOS Y ESTILOS DE BITACORA -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitácora | Conserje Smart</title>
    <link rel="icon" type="image/png" href="/conserje_smart/conserje-smart-frontend/imagenes/favicon/icono_conserje_smart.png">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/cabecera/cabecera.css">
    <!-- TITULO ESTILOS DEL MODULO BITACORA -->
    <?php foreach (['bitacora', 'menu_bitacora', 'vista_previa_bitacora'] as $estiloBitacora): ?>
        <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/modulos/bitacora/<?= $estiloBitacora; ?>.css?v=<?= filemtime(dirname(__DIR__, 6) . '/css/programa/conserje/inicio_conserje/modulos/bitacora/' . $estiloBitacora . '.css'); ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/navegacion_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/logo_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/contactos_pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/programa/conserje/inicio_conserje/pie_pagina/creado_por_pie_pagina.css">
</head>
<body class="pagina_bitacora">

    <!-- TITULO 2 CABECERA DE SESION -->
    <?php include __DIR__ . '/../../../../cabecera/cabecera.php'; ?>

    <!-- TITULO 3 CONTENIDO PRINCIPAL DE BITACORA -->
    <main class="contenido_bitacora" id="contenido_bitacora">
        <!-- TITULO 4 CABECERA BITACORA -->
        <header class="cabecera_bitacora">
            <div>
                <a class="enlace_inicio_bitacora" href="../../inicio_conserje.php">
                    <span aria-hidden="true">←</span> Volver al inicio
                </a>
                <h1>Bitácora</h1>
                <p>Registra las novedades del turno y revisa el análisis antes de guardarlo.</p>
            </div>
            <a class="boton_bitacora" id="boton_bitacora" href="novedades.php">
                Ver bitácora <span aria-hidden="true">→</span>
            </a>
        </header>

        <!-- TITULO 5 CONTENEDOR MENU BITACORA -->
        <section class="contenedor_menu_bitacora" id="contenedor_menu_bitacora" aria-labelledby="titulo_menu_bitacora">
            <?php include __DIR__ . '/menu_bitacora.php'; ?>
        </section>

        <!-- TITULO 6 PANEL VISTA PREVIA BITACORA -->
        <section class="panel_vista_previa_bitacora" id="panel_vista_previa_bitacora" aria-labelledby="titulo_vista_previa_bitacora">
            <h2 id="titulo_vista_previa_bitacora">Vista previa</h2>
            <?php include __DIR__ . '/vista_previa_bitacora.php'; ?>
        </section>
    </main>

    <!-- TITULO 7 PIE DE PAGINA -->
    <?php include __DIR__ . '/../../pie_pagina/pie_pagina.php'; ?>

</body>
</html>