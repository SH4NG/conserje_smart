<!-- TITULO ACCESO CONDOMINIO -->
<main class="acceso_condominio" id="acceso_condominio">
    <!-- TITULO IMAGEN ACCESO -->
    <div class="imagen_acceso" aria-hidden="true"></div>

    <!-- TITULO AUTENTIFICACION -->
    <section class="autentificacion" id="autentificacion" aria-labelledby="titulo_autentificacion">
        <div class="encabezado_autentificacion">
            <?php include __DIR__ . '/titulo_autentificacion.php'; ?>
            <p>Ingresa con el correo de acceso de tu cuenta.</p>
        </div>

        <!-- TITULO FORMULARIO ACCESO -->
        <form class="formulario_acceso" id="formulario_acceso" method="post"
            action="/conserje_smart/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/autentificacion_usuario.php">
            <?php include __DIR__ . '/campo_correo_autentificacion.php'; ?>
            <?php include __DIR__ . '/campo_contraseña_autentificacion.php'; ?>
            <div class="ayuda_acceso">
                <?php include __DIR__ . '/recuperar_autentificacion.php'; ?>
            </div>
            <p class="mensaje_acceso" id="mensaje_acceso" role="alert" hidden></p>
            <p class="estado_acceso" id="estado_acceso" role="status"></p>
            <?php include __DIR__ . '/boton_iniciar_sesion_autentificacion.php'; ?>
        </form>

        <!-- TITULO REGISTRO -->
        <?php include __DIR__ . '/registrar_autentificacion.php'; ?>
    </section>
</main>
