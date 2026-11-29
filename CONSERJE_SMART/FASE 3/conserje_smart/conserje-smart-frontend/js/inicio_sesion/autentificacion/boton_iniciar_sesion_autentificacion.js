// TITULO 1 PREPARAR EL FORMULARIO Y LOS MENSAJES DE ACCESO
(() => {
    const formulario = document.getElementById('formulario_acceso');
    const boton = document.getElementById('boton_iniciar_sesion_autentificacion');
    const etiqueta = boton.querySelector('[data-etiqueta-acceso]');
    const mensaje = document.getElementById('mensaje_acceso');
    const estado = document.getElementById('estado_acceso');
    const correo = formulario.elements.correo;
    const paneles = {
        admin: 'admin/inicio_admin/inicio_admin.php',
        conserje: 'conserje/inicio_conserje/inicio_conserje.php',
        residente: 'residente/inicio_residente/inicio_residente.php'
    };

    function mostrarError(texto) {
        mensaje.hidden = !texto;
        mensaje.textContent = texto;
    }

    function mostrarEspera(esperando) {
        boton.disabled = esperando;
        formulario.setAttribute('aria-busy', String(esperando));
        etiqueta.textContent = esperando ? 'Iniciando sesión…' : 'Ingresar';
    }

    formulario.addEventListener('input', () => {
        correo.setCustomValidity('');
        mostrarError('');
        estado.textContent = '';
    });
    window.addEventListener('pageshow', () => {
        mostrarEspera(false);
        estado.textContent = '';
    });

    // TITULO 2 ENVIAR CREDENCIALES Y ABRIR EL PANEL DEL USUARIO
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (boton.disabled) return;
        mostrarError('');

        const datos = new FormData(formulario);
        const usuario = correo.value.trim();
        if (!/^[^\s@]+@(conserje\.smart\.cl|admin\.conserje\.smart\.cl|residente\.conserje\.smart\.cl)$/.test(usuario)) {
            correo.setCustomValidity('Ingresa el correo de acceso que te asignó Conserje Smart.');
            correo.reportValidity();
            return;
        }
        datos.set('correo', usuario);

        estado.textContent = 'Iniciando sesión.';
        mostrarEspera(true);
        let navegando = false;
        try {
            const respuesta = await fetch(formulario.action, { method: 'POST', body: datos });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.exito) {
                mostrarError(resultado.mensaje || 'No se pudo iniciar sesión. Intenta de nuevo.');
                return;
            }
            if (!Object.hasOwn(paneles, resultado.rol)) {
                mostrarError('Tu cuenta tiene un rol que requiere revisión del administrador.');
                return;
            }
            const respaldo = new URLSearchParams(location.search).get('respaldo') === '1';
            location.assign(respaldo
                ? 'recuperacion.php?modo=codigos'
                : '/conserje_smart/conserje-smart-frontend/php/programa/' + paneles[resultado.rol]);
            navegando = true;
        } catch {
            mostrarError('No pudimos conectar. Revisa tu conexión e intenta de nuevo.');
        } finally {
            if (!navegando) {
                mostrarEspera(false);
                estado.textContent = '';
            }
        }
    });
})();
