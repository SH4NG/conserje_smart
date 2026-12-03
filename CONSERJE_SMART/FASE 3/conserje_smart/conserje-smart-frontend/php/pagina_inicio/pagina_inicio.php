<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- CSS Base y Layout -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/pagina_inicio.css">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/cabecera/cabecera.css">
    
    <!-- CSS del módulo Inicio -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/pagina_inicio/inicio/inicio.css">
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
    <!-- Contenido de la cabecera -->
    <?php include __DIR__ . '/cabecera/cabecera.php'; ?>

    <!-- Contenido pagina inicio (Incluye inicio.php) -->
    <?php include __DIR__ . '/inicio/inicio.php'; ?>

    <!-- Contenido del pie de pagina -->

    <<!-- Script de animaciones de Scroll -->
    
    <script src="/conserje_smart/conserje-smart-frontend/js/pagina_inicio/scroll_animaciones.js"></script>
    <script src="/conserje_smart/conserje-smart-frontend/js/pagina_inicio/parallax.js"></script>
</body>
</html>