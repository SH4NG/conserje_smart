<?php
// TITULO 1 RECIBIR LOS DATOS PREPARADOS POR EL BACKEND
require_once dirname(__DIR__, 3) . '/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/recuperacion.php';
$vista = prepararVistaRecuperacion();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $vista['titulo'] ?> | Conserje Smart</title>
    <link rel="stylesheet" href="../../css/inicio_sesion/inicio_sesion.css">
    <link rel="stylesheet" href="../../css/inicio_sesion/autentificacion/recuperar_autentificacion.css?v=<?= filemtime(dirname(__DIR__, 2) . '/css/inicio_sesion/autentificacion/recuperar_autentificacion.css') ?>">
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/inicio_sesion/autentificacion/campo_contraseña_autentificacion.css?v=<?= filemtime(dirname(__DIR__, 2) . '/css/inicio_sesion/autentificacion/campo_contraseña_autentificacion.css'); ?>">
    <script src="/conserje_smart/conserje-smart-frontend/js/inicio_sesion/inicio_sesion.js?v=<?= filemtime(dirname(__DIR__, 2) . '/js/inicio_sesion/inicio_sesion.js'); ?>" defer></script>
</head>
<body class="pagina_recuperacion">
    <!-- TITULO PANEL RECUPERACION -->
    <main class="panel_recuperacion" aria-labelledby="titulo_recuperacion">
        <!-- TITULO PORTADA RECUPERACION -->
        <header class="portada_recuperacion">
            <a class="marca_recuperacion" href="../pagina_inicio/pagina_inicio.php" aria-label="Conserje Smart, inicio público">
                <img src="../../imagenes/inicio_sesion/cabecera/logo_cabecera.png" width="270" height="83" alt="Conserje Smart">
            </a>
            <h1 id="titulo_recuperacion"><?= $vista['titulo'] ?></h1>
        </header>

        <!-- TITULO CONTENIDO RECUPERACION -->
        <div class="contenido_recuperacion">
            <?php if ($vista['error'] !== ''): ?>
                <p role="alert"><?= htmlspecialchars($vista['error'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($vista['codigos']): ?>
                <p>Guarda estos cinco códigos en un lugar privado. Se muestran una sola vez y cada uno permite cambiar tu contraseña una vez.</p>
                <ul class="codigos_respaldo">
                    <?php foreach ($vista['codigos'] as $codigo): ?>
                        <li><code><?= $codigo ?></code></li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif ($vista['solicitada']): ?>
                <p role="status">Si tu cuenta está habilitada para este trámite, Administración recibirá la solicitud. Acércate a la administración de tu condominio para verificar tu identidad y recibir el código.</p>
            <?php elseif ($vista['guardada']): ?>
                <p role="status">Contraseña actualizada. Ya puedes iniciar sesión con tu nueva contraseña.</p>
            <?php elseif ($vista['generar'] && !$vista['idUsuario']): ?>
                <p>Inicia sesión para generar tus códigos de respaldo.</p>
            <?php else: ?>
                <!-- TITULO FORMULARIO RECUPERACION -->
                <form class="formulario_recuperacion" method="post">
                    <input type="hidden" name="csrf" value="<?= $vista['csrf'] ?>">
                    <?php if ($vista['generar']): ?>
                        <p>Confirma tu contraseña para obtener cinco códigos nuevos. Al generarlos caducan los anteriores.</p>
                        <label>Contraseña actual<input type="password" name="actual" maxlength="72" autocomplete="current-password" required></label>
                        <button type="submit">Generar códigos</button>
                    <?php elseif ($vista['modo'] === 'solicitar'): ?>
                        <p>Ingresa tu RUT para solicitar ayuda a la administración de tu condominio. Podrás elegir una contraseña nueva cuando recibas su código.</p>
                        <label>RUT<input type="text" name="rut" maxlength="12" autocomplete="off" placeholder="12.345.678-5" required></label>
                        <button type="submit">Enviar solicitud</button>
                    <?php else: ?>
                        <!-- TITULO DATOS DE ACCESO -->
                        <fieldset>
                            <legend>Datos de acceso</legend>
                            <?php if ($vista['modo'] === 'restablecer'): ?>
                                <label>Código de Administración<input type="text" name="codigo" maxlength="48" spellcheck="false" autocomplete="off" required></label>
                                <small>El código que te entregó Administración vence en 30 minutos.</small>
                            <?php else: ?>
                            <label>Usuario de acceso (formato correo)<input type="email" name="correo" maxlength="100" autocomplete="username" required></label>
                            <label>Código de respaldo<input type="text" name="codigo" maxlength="48" spellcheck="false" autocomplete="off" aria-describedby="ayuda_codigo_respaldo" required></label>
                            <!-- TITULO AYUDA CODIGO RESPALDO -->
                            <details class="ayuda_codigo_respaldo">
                                <summary>¿Dónde encuentro mi código?</summary>
                                <p id="ayuda_codigo_respaldo">Ingresa el identificador que usas para iniciar sesión y uno de los códigos guardados en tu cuenta.</p>
                            </details>
                            <?php endif; ?>
                        </fieldset>
                        <!-- TITULO CAMBIO DE CONTRASEÑA -->
                        <fieldset>
                            <legend>Cambio de contraseña</legend>
                            <label>Nueva contraseña<input type="password" name="nueva" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="requisitos" required></label>
                            <small id="requisitos">Al menos 8 caracteres, una mayúscula, una minúscula y un número. Máximo 72 bytes.</small>
                            <label>Repite la nueva contraseña<input type="password" name="confirmar" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                        </fieldset>
                        <button type="submit">Cambiar contraseña</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>

            <!-- TITULO NAVEGACION RECUPERACION -->
            <nav class="navegacion_recuperacion" aria-label="Opciones de acceso">
                <?php if ($vista['modo'] !== 'solicitar'): ?>
                    <a href="recuperacion.php">Solicitar ayuda a Administración</a>
                <?php endif; ?>
                <?php if (in_array($vista['modo'], ['solicitar', 'respaldo'], true)): ?>
                    <a href="?modo=restablecer">Tengo un código de Administración</a>
                <?php endif; ?>
                <?php if ($vista['modo'] !== 'respaldo' && !$vista['guardada'] && !$vista['codigos']): ?>
                    <a href="?modo=respaldo">Usar un código de respaldo</a>
                <?php endif; ?>
                <?php if (!$vista['guardada'] && !$vista['codigos'] && (!$vista['generar'] || !$vista['idUsuario'])): ?>
                    <a class="enlace_codigos_recuperacion" href="<?= $vista['idUsuario'] ? '?modo=codigos' : 'inicio_sesion.php?respaldo=1' ?>">Tengo acceso y quiero generar mis códigos</a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($vista['urlPanel'], ENT_QUOTES, 'UTF-8') ?>"><?= $vista['idUsuario'] ? 'Volver a mi panel' : 'Ir al inicio de sesión' ?></a>
                <a href="../pagina_inicio/pagina_inicio.php">Volver al inicio público</a>
            </nav>
        </div>
    </main>
</body>
</html>
