// espera a que el contenido de la pagina termine de cargar
document.addEventListener("DOMContentLoaded", function () {

    // obtiene el boton de iniciar sesion mediante su id
    const botonIniciarSesionAutentificacion = document.getElementById("boton_iniciar_sesion_autentificacion");

    // comprueba si el boton de iniciar sesion existe
    if (botonIniciarSesionAutentificacion) {

        // detecta cuando se hace click en el boton de iniciar sesion
        botonIniciarSesionAutentificacion.addEventListener("click", function (evento) {

            // previene que la pagina se recargue si el boton esta dentro de un formulario
            evento.preventDefault();

            // ejecuta la validacion y autenticacion del usuario
            validarAutentificacion();
        });

    } else {

        // muestra un error en la consola si no encuentra el boton
        console.error("No se encontró el elemento con ID 'boton_iniciar_sesion_autentificacion'");
    }
});

// valida los datos y realiza la consulta a la BD a traves de PHP
async function validarAutentificacion() {

    // valida el correo
    if (!validarCampoCorreoAutentificacion()) {

        // detiene la ejecucion si el correo no es valido
        return;
    }

    // valida la contraseña
    if (!validarCampoContraseñaAutentificacion()) {

        // detiene la ejecucion si la contraseña no es valida
        return;
    }

    // obtiene el correo escrito por el usuario
    const correo = obtenerCorreoAutentificacion();

    // obtiene la contraseña escrita por el usuario
    const contraseña = obtenerContraseñaAutentificacion();

    // prepara los datos que seran enviados al PHP
    const datos = new FormData();

    // agrega el correo a los datos
    datos.append("correo", correo);

    // agrega la contraseña a los datos
    datos.append("contraseña", contraseña);

    try {

        // establece la ruta del archivo PHP que realiza la autenticacion
        const urlBackend = "/conserje_smart/conserje-smart-backend/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/autentificacion_usuario.php";

        // realiza la peticion al PHP mediante POST
        const respuesta = await fetch(urlBackend, {
            method: "POST",
            body: datos
        });

        const resultado = await respuesta.json();
        if (respuesta.ok && resultado.exito) {
            // TITULO ABRIR LA VISTA PUBLICADA PARA EL ROL AUTENTICADO
            const generarCodigos = new URLSearchParams(location.search).get('respaldo') === '1';
            const paneles = {
                admin: 'admin/inicio_admin/inicio_admin.php',
                conserje: 'conserje/inicio_conserje/inicio_conserje.php',
                residente: 'residente/inicio_residente/inicio_residente.php'
            };
            const panel = Object.hasOwn(paneles, resultado.rol) ? paneles[resultado.rol] : null;
            if (!panel) {
                alert('Tu cuenta tiene un rol que requiere revisión del administrador.');
                return;
            }
            location.assign(generarCodigos
                ? 'recuperacion.php?modo=codigos'
                : '/conserje_smart/conserje-smart-frontend/php/programa/' + panel);
        } else {

            // muestra el mensaje enviado por el PHP cuando la autenticacion falla
            alert(resultado.mensaje);
        }

    } catch (error) {

        // registra el error en la consola
        console.error("Error en el inicio de sesión:", error);

        // muestra un mensaje indicando que ocurrio un problema de conexion
        alert("Ocurrió un error en la conexión. Abre la Consola del navegador (F12) para ver más detalles.");
    }
}