<?php
// TITULO 1 PREPARAR EL ACCESO DESDE EL BACKEND
require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/acceso_usuario.php';
abrirAccesoUsuario();

// TITULO 2 VERSIONAR LOS RECURSOS DEL ACCESO
$recursos = '/conserje_smart/conserje-smart-frontend/';
$frontend = dirname(__DIR__, 2);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Conserje Smart</title>
    <link rel="icon" type="image/png" href="<?= $recursos ?>imagenes/favicon/icono_conserje_smart.png">
    <?php foreach ([
        'css/inicio_sesion/cabecera/cabecera.css',
        'css/inicio_sesion/pie_pagina/pie_pagina.css',
        'css/inicio_sesion/pie_pagina/navegacion_pie_pagina.css',
        'css/inicio_sesion/pie_pagina/logo_pie_pagina.css',
        'css/inicio_sesion/pie_pagina/contactos_pie_pagina.css',
        'css/inicio_sesion/pie_pagina/creado_por_pie_pagina.css',
        'css/inicio_sesion/autentificacion/campo_contraseña_autentificacion.css',
        'css/inicio_sesion/autentificacion/autentificacion.css',
    ] as $archivo): ?>
        <link rel="stylesheet" href="<?= $recursos . $archivo ?>?v=<?= filemtime($frontend . '/' . $archivo) ?>">
    <?php endforeach; ?>
    <?php foreach ([
        'js/inicio_sesion/inicio_sesion.js',
        'js/inicio_sesion/autentificacion/boton_iniciar_sesion_autentificacion.js',
    ] as $archivo): ?>
        <script src="<?= $recursos . $archivo ?>?v=<?= filemtime($frontend . '/' . $archivo) ?>" defer></script>
    <?php endforeach; ?>
</head>
<body class="pagina_inicio_sesion">
    <!-- TITULO CABECERA -->
    <?php include __DIR__ . '/cabecera/cabecera.php'; ?>

    <!-- TITULO AUTENTIFICACION -->
    <?php include __DIR__ . '/autentificacion/autentificacion.php'; ?>

    <!-- TITULO PIE PAGINA -->
    <?php include __DIR__ . '/pie_pagina/pie_pagina.php'; ?>
</body>
</html>
