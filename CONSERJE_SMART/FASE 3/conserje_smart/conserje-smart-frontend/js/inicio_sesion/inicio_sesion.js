// TITULO 1 AÑADIR EL CONTROL DE VISIBILIDAD A LOS CAMPOS ENMASCARADOS
const controlesContrasena = Array.from(document.querySelectorAll('input[type="password"]'), (campo, indice) => {
    const etiqueta = campo.labels[0];
    const nombre = etiqueta?.textContent.trim() || campo.getAttribute('aria-label') || campo.placeholder || 'contraseña';
    campo.id ||= 'campo_contrasena_' + indice;

    // El botón queda fuera de la etiqueta para que cada control tenga su propio foco.
    const entrada = etiqueta?.contains(campo) ? etiqueta : campo;
    const grupo = document.createElement('span');
    grupo.className = 'control_contrasena';
    entrada.before(grupo);

    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'boton_visibilidad_contrasena';
    boton.setAttribute('aria-controls', campo.id);
    grupo.append(entrada, boton);

    function cambiarVisibilidad(visible) {
        const inicio = campo.selectionStart;
        const fin = campo.selectionEnd;
        campo.type = visible ? 'text' : 'password';
        if (inicio !== null && fin !== null) {
            campo.setSelectionRange(inicio, fin);
        }
        boton.textContent = visible ? 'Ocultar' : 'Mostrar';
        boton.setAttribute('aria-label', boton.textContent + ' ' + nombre.toLocaleLowerCase('es-CL'));
    }

    cambiarVisibilidad(false);
    boton.addEventListener('click', () => {
        if (!campo.matches(':disabled')) {
            cambiarVisibilidad(campo.type === 'password');
        }
    });
    return { campo, cambiarVisibilidad };
});

// TITULO 2 VOLVER A OCULTAR AL SALIR O CERRAR EL FORMULARIO
function ocultarContrasenas(contenedor = document) {
    for (const { campo, cambiarVisibilidad } of controlesContrasena) {
        if (contenedor.contains(campo) && campo.type === 'text') {
            cambiarVisibilidad(false);
        }
    }
}

window.addEventListener('pagehide', () => ocultarContrasenas());
document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        ocultarContrasenas();
    }
});
document.addEventListener('close', (evento) => ocultarContrasenas(evento.target), true);
document.addEventListener('reset', (evento) => ocultarContrasenas(evento.target), true);
