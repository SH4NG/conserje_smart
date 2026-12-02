// TITULO 1 PREPARAR LA VISTA Y SUS CONTROLES
const panelInfraestructuraConserje = document.getElementById('contenido_infraestructura_conserje');

if (panelInfraestructuraConserje) {
    const tipoInfraestructura = panelInfraestructuraConserje.dataset.tipoInfraestructura;
    const formularioBusqueda = document.getElementById('busqueda_infraestructura_conserje');
    const campoBusqueda = document.getElementById('texto_busqueda_infraestructura_conserje');
    const listaInfraestructura = document.getElementById('lista_infraestructura_conserje');
    const estadoInfraestructura = document.getElementById('estado_infraestructura_conserje');
    const botonActualizar = document.getElementById('actualizar_infraestructura_conserje');
    const botonAnterior = document.getElementById('anterior_infraestructura_conserje');
    const botonSiguiente = document.getElementById('siguiente_infraestructura_conserje');
    const textoPagina = document.getElementById('pagina_infraestructura_conserje');
    let paginaActual = 1;
    let solicitudActual;

    // TITULO 2 CREAR ICONO DE AUTOMOVIL SIN DEPENDENCIAS EXTERNAS
    function crearIconoAutomovil() {
        const espacioSvg = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(espacioSvg, 'svg');
        svg.setAttribute('viewBox', '0 0 64 40');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        svg.classList.add('icono_automovil_conserje');

        const carroceria = document.createElementNS(espacioSvg, 'path');
        carroceria.setAttribute('d', 'M10 26 15 13h34l5 13v8H10zM18 13l4-8h20l4 8M15 20h34');
        carroceria.setAttribute('fill', 'none');
        carroceria.setAttribute('stroke', 'currentColor');
        carroceria.setAttribute('stroke-width', '3');
        carroceria.setAttribute('stroke-linecap', 'round');
        carroceria.setAttribute('stroke-linejoin', 'round');

        const ruedas = document.createElementNS(espacioSvg, 'path');
        ruedas.setAttribute('d', 'M17 34v2m30-2v2');
        ruedas.setAttribute('fill', 'none');
        ruedas.setAttribute('stroke', 'currentColor');
        ruedas.setAttribute('stroke-width', '5');
        ruedas.setAttribute('stroke-linecap', 'round');
        svg.append(carroceria, ruedas);
        return svg;
    }

    // TITULO 3 MOSTRAR TEXTO DE FORMA SEGURA
    function agregarDetalle(contenedor, etiqueta, valor) {
        if (valor === null || valor === undefined || String(valor).trim() === '') return;
        const detalle = document.createElement('p');
        detalle.className = 'detalle_tarjeta_infraestructura_conserje';
        const nombre = document.createElement('strong');
        nombre.textContent = `${etiqueta}: `;
        detalle.append(nombre, document.createTextNode(String(valor)));
        contenedor.append(detalle);
    }

    // TITULO 4 DIBUJAR CADA TIPO DE REGISTRO
    function crearTarjeta(registro) {
        const tarjeta = document.createElement('article');
        tarjeta.className = 'tarjeta_infraestructura_conserje';

        if (tipoInfraestructura === 'departamentos') {
            const torre = registro.torre_nombre || 'Sin torre asignada';
            const titulo = document.createElement('h2');
            titulo.textContent = `${torre} · Departamento ${registro.numero_departamento}`;
            tarjeta.append(titulo);
            agregarDetalle(tarjeta, 'Piso', registro.piso_departamento);

            const encabezadoResidentes = document.createElement('h3');
            encabezadoResidentes.textContent = 'Residentes';
            tarjeta.append(encabezadoResidentes);
            if (!registro.residentes || registro.residentes.length === 0) {
                const vacio = document.createElement('p');
                vacio.className = 'detalle_tarjeta_infraestructura_conserje';
                vacio.textContent = 'Sin residentes registrados';
                tarjeta.append(vacio);
            } else {
                const residentes = document.createElement('ul');
                residentes.className = 'lista_residentes_conserje';
                for (const residente of registro.residentes) {
                    const elemento = document.createElement('li');
                    const nombre = document.createElement('span');
                    nombre.textContent = residente.nombre;
                    const rol = document.createElement('span');
                    rol.className = 'rol_residente_conserje';
                    rol.textContent = residente.tipo;
                    elemento.append(nombre, rol);
                    residentes.append(elemento);
                }
                tarjeta.append(residentes);
            }
        } else if (tipoInfraestructura === 'oficinas') {
            const titulo = document.createElement('h2');
            titulo.textContent = registro.identificador;
            tarjeta.append(titulo);
            agregarDetalle(tarjeta, 'Descripción', registro.descripcion);
        } else if (tipoInfraestructura === 'estacionamientos') {
            const figura = document.createElement('div');
            figura.className = 'figura_estacionamiento_conserje';
            figura.appendChild(crearIconoAutomovil());
            const titulo = document.createElement('h2');
            titulo.textContent = `Estacionamiento ${registro.numero_estacionamiento}`;
            const departamento = document.createElement('p');
            departamento.className = 'ubicacion_estacionamiento_conserje';
            const torre = registro.torre_nombre || 'Sin torre asignada';
            departamento.textContent = `${torre} · Departamento ${registro.numero_departamento}`;
            figura.append(titulo, departamento);
            tarjeta.append(figura);
            agregarDetalle(tarjeta, 'Descripción', registro.descripcion);
        } else {
            const titulo = document.createElement('h2');
            titulo.textContent = registro.nombre;
            tarjeta.append(titulo);
            agregarDetalle(tarjeta, 'Capacidad', registro.capacidad);
            agregarDetalle(tarjeta, 'Descripción', registro.descripcion);
        }
        return tarjeta;
    }

    // TITULO 5 CONSULTAR SOLO LOS DATOS DEL CONDOMINIO DEL CONSERJE
    async function cargarInfraestructura() {
        solicitudActual?.abort();
        const solicitud = new AbortController();
        solicitudActual = solicitud;
        const parametros = new URLSearchParams({
            tipo: tipoInfraestructura,
            buscar: campoBusqueda.value.trim(),
            pagina: String(paginaActual)
        });
        const temporizador = window.setTimeout(() => solicitud.abort(), 15000);
        botonActualizar.disabled = true;
        botonAnterior.disabled = true;
        botonSiguiente.disabled = true;
        listaInfraestructura.setAttribute('aria-busy', 'true');
        estadoInfraestructura.classList.remove('error_infraestructura_conserje');
        estadoInfraestructura.textContent = 'Cargando información...';

        try {
            const respuesta = await fetch(
                `/conserje_smart/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/infraestructura/listar_infraestructura_conserje.php?${parametros}`,
                { method: 'GET', credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: solicitud.signal }
            );
            const resultado = await respuesta.json();
            if (!respuesta.ok || resultado.exito !== true) {
                throw new Error(resultado.mensaje || 'No se pudo cargar la información.');
            }
            if (solicitudActual !== solicitud) return;

            const registros = resultado.datos.registros;
            const fragmento = document.createDocumentFragment();
            for (const registro of registros) fragmento.appendChild(crearTarjeta(registro));
            listaInfraestructura.replaceChildren(fragmento);

            const total = resultado.paginacion.total;
            const etiqueta = total === 1 ? 'registro' : 'registros';
            estadoInfraestructura.textContent = total
                ? `Se encontraron ${total} ${etiqueta}.`
                : 'No hay registros que coincidan con la búsqueda.';
            paginaActual = resultado.paginacion.pagina;
            textoPagina.textContent = `Página ${paginaActual}`;
            botonAnterior.disabled = paginaActual <= 1;
            botonSiguiente.disabled = !resultado.paginacion.hay_mas;
        } catch (error) {
            if (error.name === 'AbortError') {
                if (solicitudActual === solicitud) {
                    estadoInfraestructura.textContent = 'La consulta demoró demasiado. Intenta actualizar nuevamente.';
                }
            } else {
                estadoInfraestructura.classList.add('error_infraestructura_conserje');
                estadoInfraestructura.textContent = error.message || 'No se pudo cargar la información. Intenta nuevamente.';
            }
        } finally {
            window.clearTimeout(temporizador);
            if (solicitudActual === solicitud) {
                botonActualizar.disabled = false;
                listaInfraestructura.setAttribute('aria-busy', 'false');
            }
        }
    }

    // TITULO 6 CONECTAR BUSQUEDA, PAGINACION Y ACTUALIZACION
    formularioBusqueda.addEventListener('submit', evento => {
        evento.preventDefault();
        paginaActual = 1;
        cargarInfraestructura();
    });
    botonActualizar.addEventListener('click', cargarInfraestructura);
    botonAnterior.addEventListener('click', () => {
        if (paginaActual > 1) {
            paginaActual--;
            cargarInfraestructura();
        }
    });
    botonSiguiente.addEventListener('click', () => {
        paginaActual++;
        cargarInfraestructura();
    });
    cargarInfraestructura();
}
