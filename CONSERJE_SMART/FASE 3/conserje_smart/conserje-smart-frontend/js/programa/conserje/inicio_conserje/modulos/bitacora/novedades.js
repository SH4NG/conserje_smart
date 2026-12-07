// TITULO 1 INICIALIZAR LISTADO DE NOVEDADES
(() => {
    const contenedor = document.getElementById('novedades');
    const estado = document.getElementById('estado_lista_novedades');
    const actualizar = document.getElementById('actualizar_novedades');

    if (!contenedor || !estado || !actualizar) {
        console.error('No se pudo iniciar el listado: faltan elementos de novedades.php.');
        return;
    }

    // TITULO 2 CREAR CAMPO DE DETALLE
    const etiquetasCampos = new Map([
        ['titulo', 'Título'],
        ['descripcion', 'Descripción'],
        ['categoria', 'Categoría'],
        ['tipo_lugar', 'Tipo de lugar'],
        ['lugar', 'Lugar'],
        ['fecha_evento', 'Fecha del evento'],
        ['hora_evento', 'Hora del evento'],
        ['entidad_relacionada', 'Entidades relacionadas'],
        ['etiquetas', 'Etiquetas'],
        ['observaciones', 'Observaciones']
    ]);


    const crearCampo = (etiqueta, valor) => {
        const campo = document.createElement('div');
        campo.className = 'detalle_tarjeta_novedad';

        const etiquetaElemento = document.createElement('dt');
        etiquetaElemento.className = 'etiqueta_detalle_tarjeta';
        etiquetaElemento.textContent = etiqueta;

        const valorElemento = document.createElement('dd');
        valorElemento.className = 'valor_detalle_tarjeta';
        valorElemento.textContent = valor;

        campo.append(etiquetaElemento, valorElemento);
        return campo;
    };

    // TITULO 3 CREAR TARJETA DE NOVEDAD
    const crearTarjeta = (datos) => {
        const tarjeta = document.createElement('article');
        tarjeta.className = 'tarjeta_novedad';
        tarjeta.dataset.idBitacora = String(datos.id_bitacora);

        const encabezado = document.createElement('div');
        encabezado.className = 'encabezado_tarjeta_novedad';

        const contenido = document.createElement('div');
        contenido.className = 'contenido_principal_tarjeta';

        const titulo = document.createElement('h2');
        titulo.className = 'titulo_tarjeta_novedad';
        titulo.textContent = datos.titulo;

        const descripcion = document.createElement('p');
        descripcion.className = 'descripcion_tarjeta_novedad';
        descripcion.textContent = datos.descripcion;
        contenido.append(titulo, descripcion);

        const autor = document.createElement('div');
        autor.className = 'autor_tarjeta_novedad';

        const icono = document.createElement('img');
        icono.className = 'icono_autor_tarjeta_novedad';
        icono.src = '/conserje_smart/conserje-smart-frontend/imagenes/programa/conserje/inicio_conserje/modulos/bitacora/icono_conserje.png';
        icono.alt = '';
        icono.setAttribute('aria-hidden', 'true');

        const nombreAutor = document.createElement('span');
        nombreAutor.className = 'nombre_autor_tarjeta_novedad';
        nombreAutor.textContent = datos.nombre_conserje;

        const fechaHora = document.createElement('div');
        fechaHora.className = 'fecha_hora_tarjeta_novedad';

        const fecha = document.createElement('time');
        fechaHora.append(
            crearTiempo(datos.fecha_novedad, formatearFecha),
            crearTiempo(datos.hora_novedad, formatearHora)
        );
        autor.append(icono, nombreAutor, fechaHora);
        encabezado.append(contenido, autor);

        const detalles = document.createElement('dl');
        detalles.className = 'detalles_tarjeta_novedad';

        [
            ['Categoría', datos.categoria],
            ['Tipo de lugar', datos.tipo_lugar],
            ['Lugar', datos.lugar],
            ['Fecha del evento', formatearFecha(datos.fecha_evento)],
            ['Hora del evento', formatearHora(datos.hora_evento)],
            ['Entidades relacionadas', formatearLista(datos.entidad_relacionada)],
            ['Etiquetas', formatearLista(datos.etiquetas)],
            ['Campos faltantes', formatearLista(datos.campos_faltantes?.map(campo => etiquetasCampos.get(campo) ?? campo.replaceAll('_', ' ')))],
            ['Observaciones', datos.observaciones]
        ].forEach(([etiqueta, valor]) => {
            detalles.appendChild(crearCampo(etiqueta, valor ?? 'No especificado'));
        });

        tarjeta.append(encabezado, detalles);
        return tarjeta;
    };

    // TITULO 4 FORMATEAR DATOS DE NOVEDAD
    const formatearLista = (valores) => (
        Array.isArray(valores) && valores.length > 0 ? valores.join(', ') : 'Ninguno'
    );

    const formatearFecha = (fecha) => {
        if (typeof fecha !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(fecha)) {
            return 'No especificada';
        }

        const [anio, mes, dia] = fecha.split('-');
        return `${dia}/${mes}/${anio}`;
    };

    const formatearHora = (hora) => (
        typeof hora === 'string' && /^\d{2}:\d{2}/.test(hora)
            ? hora.slice(0, 5)
            : 'No especificada'
    );


    const crearTiempo = (valor, formatear) => {
        const texto = formatear(valor);
        const elemento = document.createElement(texto === 'No especificada' ? 'span' : 'time');
        elemento.textContent = texto;
        if (elemento.tagName === 'TIME') {
            elemento.dateTime = valor;
        }
        return elemento;
    };

    // TITULO 5 CARGAR NOVEDADES DEL CONDOMINIO
    const cargarNovedades = async () => {
        actualizar.disabled = true;
        estado.dataset.estado = 'cargando';
        estado.textContent = 'Cargando novedades…';
        contenedor.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(
                '/conserje_smart/conserje-smart-backend/php/programa/conserje/inicio_conserje/modulos/bitacora/backend_bitacora/listar_bitacora.php',
                {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                }
            );
            const resultado = await respuesta.json();

            if (!respuesta.ok || resultado.exito !== true || !Array.isArray(resultado.datos)) {
                estado.dataset.estado = 'error';
                estado.textContent = resultado.mensaje || 'No se pudieron cargar las novedades. Pulsa Actualizar para reintentar.';
                return;
            }

            const registros = document.createDocumentFragment();
            const total = resultado.datos.length;
            if (total === 0) {
                const vacio = document.createElement('p');
                vacio.className = 'lista_novedades_vacia';
                vacio.textContent = 'Este condominio aún no tiene novedades guardadas.';
                registros.appendChild(vacio);
            } else {
                for (const novedad of resultado.datos) {
                    registros.appendChild(crearTarjeta(novedad));
                }
            }

            contenedor.replaceChildren(registros);
            estado.dataset.estado = 'listo';
            estado.textContent = total === 1 ? '1 novedad guardada' : `${total} novedades guardadas`;
        } catch {
            estado.dataset.estado = 'error';
            estado.textContent = 'No se pudieron cargar las novedades. Pulsa Actualizar para reintentar.';
        } finally {
            contenedor.setAttribute('aria-busy', 'false');
            actualizar.disabled = false;
        }
    };

    // TITULO 6 INICIAR Y ACTUALIZAR EL LISTADO
    actualizar.hidden = false;
    actualizar.addEventListener('click', cargarNovedades);
    cargarNovedades();
})();
