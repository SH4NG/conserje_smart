// TITULO 1 DEFINIR LAS FUENTES DEL PANEL DE INICIO
import { etiquetaDepartamento } from './modulos/visita/backend_visita/listar_visita.js';

const rutaActividadesInicio = '/conserje_smart/conserje-smart-backend/php/programa/conserje/inicio_conserje/listar_actividades_inicio.php';
const rutaModulosInicio = './modulos/';
const tiposActividadInicio = {
    visita: { titulo: 'Visita registrada', icono: 'persona', clase: 'actividad_visita' },
    paquete_recibido: { titulo: 'Paquete recibido', icono: 'paquete', clase: 'actividad_paquete' },
    paquete_retirado: { titulo: 'Paquete retirado', icono: 'paquete', clase: 'actividad_paquete' },
    bitacora: { titulo: 'Novedad de bitácora', icono: 'bitacora', clase: 'actividad_bitacora' }
};

// TITULO 2 CONSULTAR LAS ACTIVIDADES DEL CONDOMINIO
async function listarActividadesInicio(signal) {
    const respuesta = await fetch(rutaActividadesInicio, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        signal
    });
    if (!respuesta.ok) {
        const error = new Error('No se pudieron consultar las actividades.');
        error.codigoHttp = respuesta.status;
        throw error;
    }
    const resultado = await respuesta.json();
    if (resultado.exito !== true || !Array.isArray(resultado.datos)) {
        throw new Error('El servidor no devolvió un listado de actividades válido.');
    }
    return resultado.datos;
}

// TITULO 3 MOSTRAR LA FECHA DE ACTIVIDAD EN HORARIO DE SANTIAGO
export function fechaActividadInicio(valor, ahora = new Date()) {
    const partes = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(valor || '');
    if (!partes) return 'Fecha no disponible';
    const calendario = Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
        timeZone: 'America/Santiago', year: 'numeric', month: '2-digit', day: '2-digit'
    }).formatToParts(ahora).map(({ type, value }) => [type, value]));
    const hoy = `${calendario.year}-${calendario.month}-${calendario.day}`;
    const ayer = new Date(Date.UTC(Number(calendario.year), Number(calendario.month) - 1, Number(calendario.day) - 1)).toISOString().slice(0, 10);
    const dia = valor.slice(0, 10);
    const etiqueta = dia === hoy ? 'Hoy' : dia === ayer ? 'Ayer' : `${partes[3]}/${partes[2]}/${partes[1]}`;
    return `${etiqueta}, ${partes[4]}:${partes[5]}`;
}

// TITULO 4 CREAR ICONOS SIN DEPENDENCIAS EXTERNAS
function iconoActividadInicio(tipo) {
    const espacio = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(espacio, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.7');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const trazos = {
        persona: ['M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z', 'M4 21v-2a8 8 0 0 1 16 0v2H4Z'],
        paquete: ['m3 7 9-4 9 4v10l-9 4-9-4z', 'm3 7 9 4 9-4M12 11v10M7.5 5l9 4'],
        bitacora: ['M5 4h14v16H5z', 'M8 8h8m-8 4h8m-8 4h5'],
        reloj: ['M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'M12 7v5l3 2'],
        flecha: ['m9 5 7 7-7 7']
    };
    for (const dibujo of trazos[tipo]) {
        const path = document.createElementNS(espacio, 'path');
        path.setAttribute('d', dibujo);
        svg.appendChild(path);
    }
    return svg;
}

// TITULO 5 INICIALIZAR LOS ELEMENTOS DE NOVEDADES
export function inicializarActividadesInicio() {
    const lista = document.getElementById('lista_actividades_inicio');
    if (!lista) return;
    const contador = document.getElementById('contador_actividades_inicio');
    const mensaje = document.getElementById('mensaje_actividades_inicio');
    const actualizar = document.getElementById('actualizar_actividades_inicio');
    let solicitud = null;
    let temporizador;
    let sinPermiso = false;
    let ultimaVersion = null;

    // TITULO 6 DIBUJAR LAS ACTIVIDADES RECIENTES
    function dibujar(actividades) {
        const fragmento = document.createDocumentFragment();
        for (const actividad of actividades) {
            const tipo = tiposActividadInicio[actividad.tipo];
            const fila = document.createElement('li');
            const enlace = document.createElement('a');
            enlace.className = 'actividad_item actividad_enlace_inicio';

            const contenido = document.createElement('div');
            contenido.className = 'detalle_actividad_inicio';
            const titulo = document.createElement('strong');
            titulo.textContent = tipo.titulo;
            const descripcion = document.createElement('p');
            const detalle = document.createElement('p');

            if (actividad.tipo === 'visita') {
                enlace.href = rutaModulosInicio + 'visita/visita.php?visita=' + encodeURIComponent(actividad.id) + '#contenedor_tablero_visita';
                descripcion.textContent = `${actividad.nombre} (RUT ${actividad.detalle})`;
                detalle.textContent = etiquetaDepartamento(actividad);
            } else if (actividad.tipo === 'bitacora') {
                enlace.href = rutaModulosInicio + 'bitacora/novedades.php';
                descripcion.textContent = actividad.nombre;
                detalle.textContent = actividad.detalle || '';
            } else {
                const bandeja = actividad.bandeja === 'retirados' ? 'retirados' : 'pendientes';
                enlace.href = rutaModulosInicio + 'paqueteria/paqueteria.php?tab=' + bandeja;
                descripcion.textContent = actividad.nombre || 'Empresa sin informar';
                detalle.textContent = etiquetaDepartamento(actividad);
            }

            contenido.append(titulo, descripcion);
            if (detalle.textContent) contenido.append(detalle);

            const icono = document.createElement('span');
            icono.className = 'actividad_icono ' + tipo.clase;
            icono.appendChild(iconoActividadInicio(tipo.icono));

            const fecha = document.createElement('span');
            fecha.className = 'fecha_actividad_inicio';
            fecha.appendChild(iconoActividadInicio('reloj'));
            const hora = document.createElement('time');
            hora.dateTime = actividad.fecha.replace(' ', 'T');
            hora.textContent = fechaActividadInicio(actividad.fecha);
            hora.title = 'Hora de Santiago: ' + actividad.fecha;
            fecha.appendChild(hora);

            const flecha = iconoActividadInicio('flecha');
            flecha.classList.add('flecha_actividad_inicio');
            enlace.append(icono, contenido, fecha, flecha);
            fila.appendChild(enlace);
            fragmento.appendChild(fila);
        }
        lista.replaceChildren(fragmento);
    }

    // TITULO 7 CARGAR LAS ACTIVIDADES DEL CONDOMINIO
    async function cargar({ manual = false } = {}) {
        if (solicitud || document.hidden || sinPermiso || !navigator.onLine) return;
        clearTimeout(temporizador);
        const actual = new AbortController();
        const limiteEspera = setTimeout(() => actual.abort(new DOMException('La consulta tardó demasiado.', 'TimeoutError')), 15000);
        solicitud = actual;
        actualizar.disabled = true;
        lista.setAttribute('aria-busy', 'true');
        if (manual || ultimaVersion === null) mensaje.textContent = 'Cargando actividades recientes…';
        try {
            const recientes = (await listarActividadesInicio(actual.signal))
                .filter(actividad => Object.hasOwn(tiposActividadInicio, actividad.tipo));
            const version = JSON.stringify(recientes);
            // evita reemplazar un enlace que el conserje tiene enfocado
            if (version !== ultimaVersion) {
                dibujar(recientes);
                ultimaVersion = version;
            }
            contador.hidden = false;
            contador.textContent = `${recientes.length} ${recientes.length === 1 ? 'reciente' : 'recientes'}`;
            mensaje.classList.remove('error');
            mensaje.textContent = recientes.length ? 'Ordenadas de la más reciente a la más antigua.' : 'Todavía no hay actividades en este condominio.';
        } catch (error) {
            if (error.name === 'AbortError') return;
            if ([401, 403].includes(error.codigoHttp)) {
                sinPermiso = true;
                lista.replaceChildren();
                contador.hidden = true;
                ultimaVersion = null;
            }
            mensaje.classList.add('error');
            mensaje.textContent = sinPermiso
                ? 'Tu sesión no permite consultar las actividades. Inicia sesión como conserje nuevamente.'
                : 'No se pudieron actualizar las actividades. ' + (ultimaVersion === null ? 'Pulsa Actualizar para reintentar.' : 'Se conservan los últimos datos recibidos; pulsa Actualizar para reintentar.');
        } finally {
            clearTimeout(limiteEspera);
            if (solicitud === actual) {
                solicitud = null;
                actualizar.disabled = sinPermiso;
                lista.setAttribute('aria-busy', 'false');
                programarActualizacion();
            }
        }
    }

    // TITULO 8 ACTUALIZAR MIENTRAS EL INICIO ESTE VISIBLE
    function programarActualizacion() {
        clearTimeout(temporizador);
        if (!document.hidden && !sinPermiso && navigator.onLine) temporizador = setTimeout(cargar, 30000);
    }
    actualizar.addEventListener('click', () => cargar({ manual: true }));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimeout(temporizador);
            solicitud?.abort();
        } else {
            cargar();
        }
    });
    window.addEventListener('offline', () => {
        clearTimeout(temporizador);
        solicitud?.abort();
        mensaje.textContent = 'Sin conexión. Las novedades se actualizarán cuando vuelva la conexión.';
    });
    window.addEventListener('online', () => cargar());
    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) cargar();
    });
    window.addEventListener('pagehide', () => { clearTimeout(temporizador); solicitud?.abort(); });
    document.addEventListener('visita:actualizada', () => cargar());
    if (navigator.onLine) cargar();
    else {
        lista.setAttribute('aria-busy', 'false');
        mensaje.textContent = 'Sin conexión. Conéctate para consultar las actividades recientes.';
    }
}

// TITULO 9 INICIAR LAS NOVEDADES CON LA ESTRUCTURA DISPONIBLE
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializarActividadesInicio, { once: true });
} else {
    inicializarActividadesInicio();
}
