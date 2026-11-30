// TITULO 1 LIMPIAR EL FORMATO DEL RUT
// conserva los caracteres inválidos para que la validación pueda rechazarlos
export function limpiarRut(valor) {
    return String(valor).trim().toUpperCase().replace(/[.\s-]/g, '');
}

// TITULO 2 VALIDAR EL DIGITO VERIFICADOR DEL RUT
export function validarRut(valor) {
    const rut = limpiarRut(valor);
    if (!/^\d{1,8}[0-9K]$/.test(rut)) {
        return false;
    }
    const cuerpo = rut.slice(0, -1);
    if (Number(cuerpo) === 0) {
        return false;
    }
    let suma = 0;
    let multiplicador = 2;
    for (let indice = cuerpo.length - 1; indice >= 0; indice--) {
        suma += Number(cuerpo[indice]) * multiplicador;
        multiplicador = multiplicador === 7 ? 2 : multiplicador + 1;
    }
    const resto = 11 - (suma % 11);
    const digito = resto === 11 ? '0' : resto === 10 ? 'K' : String(resto);
    return rut.slice(-1) === digito;
}

// TITULO 3 FORMATEAR EL RUT CON PUNTOS Y GUION
export function formatearRut(valor) {
    const rut = limpiarRut(valor);
    if (!/^\d{1,8}[0-9K]$/.test(rut)) {
        return String(valor).trim();
    }
    return `${String(Number(rut.slice(0, -1))).replace(/\B(?=(\d{3})+(?!\d))/g, '.')}-${rut.slice(-1)}`;
}

// TITULO 4 EDITAR EL RUT POR DIGITOS Y CONSERVAR EL CURSOR
export function inicializarRutVisita() {
    const campo = document.getElementById('rut_visitante');
    if (!campo || campo.dataset.formatoRut) return;
    campo.dataset.formatoRut = 'activo';

    function mostrarEdicion(limpio, posicion) {
        const cuerpo = limpio.slice(0, -1);
        const formato = cuerpo ? cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + limpio.slice(-1) : limpio;
        campo.value = formato;
        let cursor = 0;
        while (cursor < formato.length && posicion > 0) {
            if (/[0-9K]/.test(formato[cursor])) posicion--;
            cursor++;
        }
        campo.setSelectionRange(cursor, cursor);
    }

    function editar(texto, borrado = '') {
        const actual = limpiarRut(campo.value);
        let inicio = limpiarRut(campo.value.slice(0, campo.selectionStart)).length;
        let fin = limpiarRut(campo.value.slice(0, campo.selectionEnd)).length;
        if (inicio === fin && borrado === 'deleteContentBackward') inicio = Math.max(0, inicio - 1);
        if (inicio === fin && borrado === 'deleteContentForward') fin++;
        const insertar = limpiarRut(texto);
        const nuevo = actual.slice(0, inicio) + insertar + actual.slice(fin);
        if (!/^\d{0,8}[\dK]?$/.test(nuevo)) return;
        mostrarEdicion(nuevo, inicio + insertar.length);
        campo.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // TITULO 5 CONTROLAR ESCRITURA, BORRADO Y PEGADO
    campo.addEventListener('beforeinput', evento => {
        if (campo.readOnly || !evento.cancelable || evento.isComposing) return;
        if (['deleteContentBackward', 'deleteContentForward'].includes(evento.inputType)) {
            evento.preventDefault();
            editar('', evento.inputType);
        } else if (evento.inputType.startsWith('insert') && typeof evento.data === 'string') {
            evento.preventDefault();
            editar(evento.data);
        }
    });
    campo.addEventListener('paste', evento => {
        if (campo.readOnly || !evento.clipboardData) return;
        evento.preventDefault();
        editar(evento.clipboardData.getData('text/plain'));
    });
    campo.addEventListener('input', evento => {
        // Algunos teclados móviles y el autocompletado entregan solo el evento input.
        const limpio = limpiarRut(campo.value);
        if (!evento.isComposing && !campo.readOnly && /^\d{0,8}[\dK]?$/.test(limpio)) {
            mostrarEdicion(limpio, limpiarRut(campo.value.slice(0, campo.selectionStart)).length);
        }
        campo.setCustomValidity('');
        campo.removeAttribute('aria-invalid');
    });

    // TITULO 6 VALIDAR Y FORMATEAR AL SALIR DEL CAMPO
    campo.addEventListener('blur', () => {
        const valido = !campo.value.trim() || validarRut(campo.value);
        campo.setCustomValidity(valido ? '' : 'Ingresa un RUT válido.');
        campo.setAttribute('aria-invalid', String(!valido));
        if (valido && campo.value.trim()) {
            campo.value = formatearRut(campo.value);
        }
    });
}
