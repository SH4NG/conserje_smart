<?php
// TITULO VERSION DE RECURSOS DE PORTADA
$raizFrontendPortada = dirname(__DIR__, 2);
$versionCssPortada = filemtime($raizFrontendPortada . '/css/pagina_inicio/inicio/inicio.css');
$versionScrollPortada = filemtime($raizFrontendPortada . '/js/pagina_inicio/scroll_animaciones.js');
$versionParallaxPortada = filemtime($raizFrontendPortada . '/js/pagina_inicio/parallax.js');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- CSS Base y Layout -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/pagina_inicio.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/cabecera/cabecera.css">
    
    <!-- TITULO ESTILOS PIE PAGINA -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/pie_pagina/pie_pagina.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/pie_pagina/navegacion_pie_pagina.css">

    <!-- TITULO ESTILOS PORTADA -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/inicio.css?v=<?= $versionCssPortada; ?>">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/quienes_somos/quienes_somos.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/nuestro_objetivo/nuestro_objetivo.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/nuestra_vision/nuestra_vision.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/consultas/consultas.css">
    
    <!-- Fuentes Google -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    
    <link rel="icon" type="image/png" href="/conserje_smart/conserje-smart-frontend/imagenes/favicon/icono_conserje_smart.png">
    <title> INICIO - Conserje Smart </title>
</head>
<body>
    <!-- TITULO CABECERA -->
    <?php include __DIR__ . '/cabecera/cabecera.php'; ?>

    <!-- TITULO PORTADA -->
    <main class="contenedor_portada">
        <?php include __DIR__ . '/inicio/inicio.php'; ?>
    </main>

    <!-- TITULO PIE PAGINA PORTADA -->
    <footer class="pie_pagina_portada">
        <?php include __DIR__ . '/pie_pagina/pie_pagina.php'; ?>
    </footer>

    <!-- TITULO ANIMACIONES PORTADA -->
    <script defer src="/conserje_smart/conserje-smart-frontend/js/pagina_inicio/scroll_animaciones.js?v=<?= $versionScrollPortada; ?>"></script>
    <script defer src="/conserje_smart/conserje-smart-frontend/js/pagina_inicio/parallax.js?v=<?= $versionParallaxPortada; ?>"></script>
</body>
</html>
