// TITULO 1 IMPORTAR LOS CONTROLES Y PETICIONES DE INFRAESTRUCTURA
import { celdaAdmin, botonAdmin, mensajeAdmin, prepararDialogoAdmin, notificarAdmin } from '../autorizaciones/backend_autorizaciones/api_admin.js';
import {
    listarInfraestructuraAdmin, guardarTorreAdmin, guardarDepartamentoAdmin,
    generarDepartamentosAdmin, listarEstructurasAdmin, guardarEstructuraAdmin,
    cambiarEstadoEstructuraAdmin
} from './backend_infraestructura/infraestructura_api_admin.js';

// TITULO 2 INICIALIZAR LA ESTRUCTURA DEL CONDOMINIO
export function iniciarInfraestructuraAdmin() {
    const filtros = document.getElementById('filtros_infraestructura_admin');
    const mensaje = document.getElementById('mensaje_infraestructura_admin');
    const cuerpo = document.getElementById('filas_infraestructura_admin');
    const anterior = document.getElementById('anterior_infraestructura_admin');
    const siguiente = document.getElementById('siguiente_infraestructura_admin');
    const actualizar = document.getElementById('actualizar_infraestructura_admin');
    const modalTorre = prepararDialogoAdmin('dialogo_torre_admin');
    const modalDepartamento = prepararDialogoAdmin('dialogo_departamento_admin');
    const modalGeneracion = prepararDialogoAdmin('dialogo_generacion_admin');
    const formTorre = document.getElementById('formulario_torre_admin');
    const formDepartamento = document.getElementById('formulario_departamento_admin');
    const formGeneracion = document.getElementById('formulario_generacion_admin');
    const confirmar = document.getElementById('confirmar_generacion_admin');
    const vistaPrevia = document.getElementById('vista_previa_generacion_admin');
    let pagina = 1, torres = [], departamentos = [], solicitud, firma = '';

    // TITULO 3 MOSTRAR LAS TORRES SIN SUPONER SUS CANTIDADES DE PISOS
    function dibujarTorres() {
        const lista = document.getElementById('lista_torres_admin');
        lista.replaceChildren();
        if (!torres.length) {
            const vacio = document.createElement('p');
            vacio.className = 'estado_vacio_admin';
            vacio.textContent = 'Todavía no hay torres configuradas. Agrega las que existen en tu condominio.';
            lista.append(vacio);
        }
        for (const torre of torres) {
            const tarjeta = document.createElement('article');
            tarjeta.className = 'torre_infra_admin';
            const nombre = document.createElement('strong');
            nombre.textContent = torre.nombre;
            const detalle = document.createElement('p');
            detalle.textContent = torre.cantidad_pisos == null ? 'Importada de la BD. Confirma sus pisos.' :
                torre.cantidad_pisos + ' pisos · desde ' + torre.piso_inicial + ' hasta ' + (Number(torre.piso_inicial) + Number(torre.cantidad_pisos) - 1);
            tarjeta.append(nombre, detalle, botonAdmin('Configurar', 'editar_torre', torre.id_torre, torre.nombre));
            lista.append(tarjeta);
        }
        const anteriorFiltro = filtros.elements.torre.value;
        filtros.elements.torre.replaceChildren(new Option('Todas', ''), new Option('Sin torre asignada', 'sin_torre'));
        for (const torre of torres) filtros.elements.torre.add(new Option(torre.nombre, torre.id_torre));
        filtros.elements.torre.value = [...filtros.elements.torre.options].some(op => op.value === anteriorFiltro) ? anteriorFiltro : '';
        document.querySelectorAll('[data-torres-infra]').forEach(select => {
            const valor = select.value;
            select.replaceChildren(new Option('Selecciona una torre', ''));
            for (const torre of torres) {
                const opcion = new Option(torre.nombre + (torre.cantidad_pisos == null ? ' · configura pisos' : ''), torre.id_torre);
                opcion.disabled = torre.cantidad_pisos == null;
                select.add(opcion);
            }
            select.value = valor;
        });
        const disponibles = torres.some(t => t.cantidad_pisos != null);
        document.getElementById('nuevo_departamento_admin').disabled = !disponibles;
        document.getElementById('generar_departamentos_admin').disabled = !disponibles;
    }

    // TITULO 4 CONSULTAR DEPARTAMENTOS Y PAGINACION
    async function cargar() {
        solicitud?.abort();
        const actual = new AbortController(); solicitud = actual;
        actualizar.disabled = anterior.disabled = siguiente.disabled = true;
        cuerpo.setAttribute('aria-busy', 'true');
        mensajeAdmin(mensaje, 'Consultando infraestructura...');
        try {
            const resultado = await listarInfraestructuraAdmin({ ...Object.fromEntries(new FormData(filtros)), pagina }, actual.signal);
            if (actual.signal.aborted) return;
            if (!resultado.datos.departamentos.length && pagina > 1) { pagina--; return cargar(); }
            torres = resultado.datos.torres; departamentos = resultado.datos.departamentos;
            dibujarTorres();
            const resumen = document.getElementById('resumen_infraestructura_admin');
            resumen.replaceChildren();
            for (const texto of [
                resultado.datos.totales.torres + ' torres',
                resultado.datos.totales.departamentos + ' departamentos',
                resultado.datos.totales.sin_torre + ' sin torre asignada',
                resultado.datos.totales.torres_sin_configurar + ' torres por revisar'
            ]) {
                const dato = document.createElement('span'); dato.textContent = texto; resumen.append(dato);
            }
            cuerpo.replaceChildren();
            for (const depto of departamentos) {
                const fila = document.createElement('tr');
                celdaAdmin(fila, '#' + depto.id_departamento);
                celdaAdmin(fila, depto.torre_departamento || 'Sin torre asignada');
                celdaAdmin(fila, depto.numero_departamento);
                celdaAdmin(fila, depto.piso_departamento);
                celdaAdmin(fila, '').append(botonAdmin('Editar / asignar', 'editar_departamento', depto.id_departamento, depto.numero_departamento));
                cuerpo.append(fila);
            }
            if (!departamentos.length) {
                const fila = document.createElement('tr');
                celdaAdmin(fila, 'No hay departamentos para esta búsqueda.').colSpan = 5; cuerpo.append(fila);
            }
            document.getElementById('pagina_infraestructura_admin').textContent = 'Página ' + pagina + ' · ' + resultado.total + ' departamentos';
            anterior.disabled = pagina === 1; siguiente.disabled = !resultado.hay_mas;
            mensajeAdmin(mensaje);
        } catch (error) {
            if (error.name !== 'AbortError') mensajeAdmin(mensaje, error.message, 'error');
        } finally {
            if (solicitud === actual) { actualizar.disabled = false; cuerpo.removeAttribute('aria-busy'); }
        }
    }
    filtros.addEventListener('submit', evento => { evento.preventDefault(); pagina = 1; cargar(); });
    filtros.elements.torre.addEventListener('change', () => { pagina = 1; cargar(); });
    actualizar.addEventListener('click', cargar);
    anterior.addEventListener('click', () => { if (pagina > 1) { pagina--; cargar(); } });
    siguiente.addEventListener('click', () => { pagina++; cargar(); });
    document.addEventListener('admin:seccion', ({ detail }) => { if (detail === 'infraestructura') cargar(); });

    // TITULO 5 ABRIR LA CONFIGURACION DE UNA TORRE
    document.getElementById('nueva_torre_admin').addEventListener('click', () => {
        formTorre.reset();
        document.getElementById('titulo_torre_admin').textContent = 'Agregar torre';
        mensajeAdmin(document.getElementById('mensaje_torre_admin'));
        modalTorre.dialogo.showModal();
    });
    document.getElementById('lista_torres_admin').addEventListener('click', evento => {
        const boton = evento.target.closest('button[data-accion="editar_torre"]');
        const torre = boton && torres.find(t => String(t.id_torre) === boton.dataset.id);
        if (!torre) return;
        formTorre.reset();
        for (const nombre of ['id_torre', 'version', 'nombre', 'piso_inicial', 'cantidad_pisos']) formTorre.elements.namedItem(nombre).value = torre[nombre] ?? '';
        document.getElementById('titulo_torre_admin').textContent = 'Configurar torre ' + torre.nombre;
        mensajeAdmin(document.getElementById('mensaje_torre_admin'));
        modalTorre.dialogo.showModal();
    });

    // TITULO 6 CONFIGURAR EL DEPARTAMENTO SIN CAMBIAR SU IDENTIFICADOR
    document.getElementById('nuevo_departamento_admin').addEventListener('click', () => {
        formDepartamento.reset();
        document.getElementById('titulo_departamento_admin').textContent = 'Agregar departamento';
        mensajeAdmin(document.getElementById('mensaje_departamento_admin'));
        modalDepartamento.dialogo.showModal();
    });
    cuerpo.addEventListener('click', evento => {
        const boton = evento.target.closest('button[data-accion="editar_departamento"]');
        const depto = boton && departamentos.find(d => String(d.id_departamento) === boton.dataset.id);
        if (!depto) return;
        formDepartamento.reset();
        for (const nombre of ['id_departamento', 'version', 'numero_departamento', 'piso_departamento']) formDepartamento.elements.namedItem(nombre).value = depto[nombre] ?? '';
        formDepartamento.elements.id_torre.value = depto.id_torre_fk ?? '';
        ajustarPisos(formDepartamento);
        document.getElementById('titulo_departamento_admin').textContent = 'Editar departamento #' + depto.id_departamento;
        mensajeAdmin(document.getElementById('mensaje_departamento_admin'));
        modalDepartamento.dialogo.showModal();
    });
    function ajustarPisos(formulario) {
        const torre = torres.find(t => String(t.id_torre) === formulario.elements.id_torre.value);
        for (const nombre of ['piso_departamento', 'piso_desde', 'piso_hasta']) {
            const campo = formulario.elements.namedItem(nombre);
            if (!campo) continue;
            if (torre?.cantidad_pisos != null) {
                campo.min = torre.piso_inicial; campo.max = Number(torre.piso_inicial) + Number(torre.cantidad_pisos) - 1;
            } else { campo.removeAttribute('min'); campo.removeAttribute('max'); }
        }
    }
    formDepartamento.elements.id_torre.addEventListener('change', () => ajustarPisos(formDepartamento));
    formGeneracion.elements.id_torre.addEventListener('change', () => ajustarPisos(formGeneracion));

    // TITULO 7 GUARDAR LOS CAMBIOS DE TORRES Y DEPARTAMENTOS
    for (const [formulario, modal, operacion, idMensaje] of [
        [formTorre, modalTorre, guardarTorreAdmin, 'mensaje_torre_admin'],
        [formDepartamento, modalDepartamento, guardarDepartamentoAdmin, 'mensaje_departamento_admin']
    ]) formulario.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (modal.ocupado || !formulario.reportValidity()) return;
        const datos = new FormData(formulario), estado = document.getElementById(idMensaje);
        modal.bloquear(true); mensajeAdmin(estado, 'Guardando...');
        try {
            const resultado = await operacion(datos);
            modal.dialogo.close(); pagina = 1; await cargar();
            mensajeAdmin(mensaje, resultado.mensaje, 'exito'); notificarAdmin('infraestructura');
        } catch (error) { mensajeAdmin(estado, error.message, 'error'); }
        finally { modal.bloquear(false); }
    });

    // TITULO 8 EXIGIR UNA VISTA PREVIA PARA GENERAR DEPARTAMENTOS
    function limpiarPrevia() { firma = ''; vistaPrevia.hidden = true; confirmar.disabled = true; }
    document.getElementById('generar_departamentos_admin').addEventListener('click', () => {
        formGeneracion.reset(); limpiarPrevia();
        mensajeAdmin(document.getElementById('mensaje_generacion_admin'));
        modalGeneracion.dialogo.showModal();
    });
    formGeneracion.addEventListener('input', limpiarPrevia);
    formGeneracion.addEventListener('change', limpiarPrevia);
    async function generar(accion) {
        if (modalGeneracion.ocupado || !formGeneracion.reportValidity() || (accion === 'guardar' && !firma)) return;
        const datos = new FormData(formGeneracion), estado = document.getElementById('mensaje_generacion_admin');
        modalGeneracion.bloquear(true); mensajeAdmin(estado, accion === 'guardar' ? 'Creando departamentos...' : 'Preparando la vista previa...');
        try {
            const resultado = await generarDepartamentosAdmin(datos, accion, firma);
            if (accion === 'previsualizar') {
                firma = resultado.datos.firma;
                document.getElementById('cantidad_generacion_admin').textContent = resultado.datos.cantidad + ' departamentos nuevos. Revisa los números antes de confirmar.';
                const filas = document.getElementById('filas_generacion_admin'); filas.replaceChildren();
                for (const dato of resultado.datos.departamentos) {
                    const fila = document.createElement('tr'); celdaAdmin(fila, dato.piso); celdaAdmin(fila, dato.numero); filas.append(fila);
                }
                vistaPrevia.hidden = false; mensajeAdmin(estado, resultado.mensaje);
            } else {
                modalGeneracion.dialogo.close(); limpiarPrevia(); pagina = 1; await cargar();
                mensajeAdmin(mensaje, resultado.mensaje, 'exito'); notificarAdmin('infraestructura');
            }
        } catch (error) { limpiarPrevia(); mensajeAdmin(estado, error.message, 'error'); }
        finally { modalGeneracion.bloquear(false); confirmar.disabled = !firma; }
    }
    formGeneracion.addEventListener('submit', evento => { evento.preventDefault(); generar('previsualizar'); });
    confirmar.addEventListener('click', () => generar('guardar'));

    // TITULO 9 GESTIONAR LAS ESTRUCTURAS Y LOS RESIDENTES
    const tipoEstructura = document.getElementById('titulo_estructuras_admin');
    const filtrosEstructura = document.getElementById('filtros_estructuras_admin');
    const filasEstructura = document.getElementById('filas_estructuras_admin');
    const anteriorEstructura = document.getElementById('anterior_estructuras_admin');
    const siguienteEstructura = document.getElementById('siguiente_estructuras_admin');
    const modalEstructura = prepararDialogoAdmin('dialogo_estructura_admin');
    const formularioEstructura = document.getElementById('formulario_estructura_admin');
    const mensajeEstructura = document.getElementById('mensaje_estructuras_admin');
    const tiposEstructura = {
        estacionamientos: {
            titulo: 'Estacionamientos', accion: 'Agregar estacionamiento',
            campos: ['identificador', 'departamento', 'descripcion'],
            etiqueta: 'Número de estacionamiento'
        },
        oficinas: {
            titulo: 'Oficinas', accion: 'Agregar oficina',
            campos: ['identificador', 'descripcion'], etiqueta: 'Nombre o identificación'
        },
        espacios_comunes: {
            titulo: 'Espacios comunes', accion: 'Agregar espacio común',
            campos: ['identificador', 'capacidad', 'descripcion'], etiqueta: 'Nombre del espacio'
        },
        residentes: {
            titulo: 'Residentes', accion: 'Agregar residente',
            campos: ['departamento', 'rut', 'tipo', 'nombre', 'apellido', 'telefono', 'correo'],
            etiqueta: 'Nombre del residente'
        }
    };
    let tipoSeleccionado = 'estacionamientos';
    let paginaEstructura = 1;
    let registrosEstructura = [];
    let departamentosEstructura = [];
    let solicitudEstructura;

    function esActivoEstructura(registro) {
        return registro.activo === true || registro.activo === 1 ||
            registro.activo === '1' || registro.activo === 't' || registro.activo === 'true';
    }

    function nombreDepartamentoEstructura(registro) {
        const torre = registro.torre_departamento ? 'Torre ' + registro.torre_departamento + ' · ' : '';
        return torre + 'Depto. ' + registro.numero_departamento;
    }

    function presentarRegistroEstructura(fila, registro) {
        const activo = esActivoEstructura(registro);
        let detalle = registro.descripcion || '';
        let identificacion = registro.identificador || '';
        if (tipoSeleccionado === 'estacionamientos') {
            detalle = nombreDepartamentoEstructura(registro);
        } else if (tipoSeleccionado === 'espacios_comunes') {
            detalle = [registro.capacidad ? registro.capacidad + ' personas' : '', registro.descripcion || ''].filter(Boolean).join(' · ');
        } else if (tipoSeleccionado === 'residentes') {
            identificacion = registro.nombre + ' ' + registro.apellido;
            const tipos = {
                propietario: 'Propietario',
                arrendatario: 'Arrendatario · responsable',
                conviviente: 'Conviviente'
            };
            detalle = [tipos[registro.tipo_residente] || 'Tipo pendiente', nombreDepartamentoEstructura(registro),
                registro.telefono, registro.correo].filter(Boolean).join(' · ');
        }
        celdaAdmin(fila, identificacion, tipoSeleccionado === 'residentes' ? registro.rut : '');
        celdaAdmin(fila, detalle);
        celdaAdmin(fila, activo ? 'Activo' : 'Archivado');
        const acciones = celdaAdmin(fila, '');
        acciones.append(
            botonAdmin('Editar', 'editar_estructura', registro.id, identificacion),
            botonAdmin(activo ? 'Archivar' : 'Reactivar', 'estado_estructura', registro.id, identificacion)
        );
    }

    function dibujarEstructuras(registros) {
        filasEstructura.replaceChildren();
        if (!registros.length) {
            const fila = document.createElement('tr');
            celdaAdmin(fila, 'No hay registros para este filtro.').colSpan = 4;
            filasEstructura.append(fila);
            return;
        }
        for (const registro of registros) {
            const fila = document.createElement('tr');
            presentarRegistroEstructura(fila, registro);
            filasEstructura.append(fila);
        }
    }

    function actualizarDepartamentosEstructura(select, seleccionado = '') {
        select.replaceChildren(new Option('Selecciona un departamento', ''));
        for (const departamento of departamentosEstructura) {
            const torre = departamento.torre_departamento ? 'Torre ' + departamento.torre_departamento + ' · ' : '';
            const piso = departamento.piso_departamento == null ? '' : ' · Piso ' + departamento.piso_departamento;
            const opcion = new Option(torre + 'Depto. ' + departamento.numero_departamento + piso, departamento.id_departamento);
            select.add(opcion);
        }
        select.value = String(seleccionado || '');
    }

    function configurarDialogoEstructura(tipo, registro = null) {
        const config = tiposEstructura[tipo];
        const obtenerCampo = nombre => formularioEstructura.elements.namedItem(nombre);
        formularioEstructura.reset();
        obtenerCampo('tipo').value = tipo;
        obtenerCampo('id').value = registro?.id || '';
        obtenerCampo('version').value = registro?.version || '';
        document.getElementById('titulo_dialogo_estructura_admin').textContent =
            registro ? 'Editar ' + config.titulo.toLowerCase() : config.accion;
        document.getElementById('nota_dialogo_estructura_admin').textContent =
            tipo === 'residentes'
                ? 'Se crea una ficha sin cuenta de acceso. Un departamento puede tener varios propietarios y convivientes, pero solo un arrendatario activo.'
                : 'Los registros archivados se conservan y pueden reactivarse.';
        document.getElementById('etiqueta_identificador_estructura_admin').textContent = config.etiqueta;
        for (const grupo of formularioEstructura.querySelectorAll('[data-campo-estructura]')) {
            const campo = grupo.dataset.campoEstructura;
            const mostrar = config.campos.includes(campo);
            grupo.hidden = !mostrar;
            const control = grupo.querySelector('input, select, textarea');
            if (control) control.required = mostrar && ['identificador', 'departamento', 'rut', 'tipo', 'nombre', 'apellido'].includes(campo);
        }
        if (config.campos.includes('departamento')) {
            actualizarDepartamentosEstructura(obtenerCampo('id_departamento'), registro?.id_departamento_fk);
        }
        for (const [nombreCampo, propiedad] of [
            ['identificador', 'identificador'], ['descripcion', 'descripcion'], ['capacidad', 'capacidad'],
            ['rut', 'rut'], ['tipo_residente', 'tipo_residente'], ['nombre', 'nombre'], ['apellido', 'apellido'],
            ['telefono', 'telefono'], ['correo', 'correo']
        ]) {
            const control = obtenerCampo(nombreCampo);
            if (control) control.value = registro?.[propiedad] ?? '';
        }
        mensajeAdmin(document.getElementById('mensaje_dialogo_estructura_admin'));
        modalEstructura.dialogo.showModal();
    }

    async function cargarEstructuras() {
        solicitudEstructura?.abort();
        const actual = new AbortController();
        solicitudEstructura = actual;
        registrosEstructura = [];
        filasEstructura.replaceChildren();
        const cargando = document.createElement('tr');
        celdaAdmin(cargando, 'Cargando registros...').colSpan = 4;
        filasEstructura.append(cargando);
        anteriorEstructura.disabled = siguienteEstructura.disabled = true;
        filasEstructura.setAttribute('aria-busy', 'true');
        mensajeAdmin(mensajeEstructura, 'Consultando ' + tiposEstructura[tipoSeleccionado].titulo.toLowerCase() + '...');
        try {
            const resultado = await listarEstructurasAdmin(tipoSeleccionado, {
                ...Object.fromEntries(new FormData(filtrosEstructura)), pagina: paginaEstructura
            }, actual.signal);
            if (actual.signal.aborted) return;
            const registros = resultado.datos.registros;
            if (!Array.isArray(registros)) throw new Error('El listado recibido no tiene el formato esperado.');
            if (!registros.length && paginaEstructura > 1) {
                paginaEstructura--;
                return cargarEstructuras();
            }
            registrosEstructura = registros;
            departamentosEstructura = resultado.datos.departamentos;
            dibujarEstructuras(registrosEstructura);
            document.getElementById('pagina_estructuras_admin').textContent =
                'Página ' + paginaEstructura + ' · ' + resultado.total + ' registros';
            anteriorEstructura.disabled = paginaEstructura === 1;
            siguienteEstructura.disabled = !resultado.hay_mas;
            mensajeAdmin(mensajeEstructura);
        } catch (error) {
            if (error.name !== 'AbortError') mensajeAdmin(mensajeEstructura, error.message, 'error');
        } finally {
            if (solicitudEstructura === actual) filasEstructura.removeAttribute('aria-busy');
        }
    }

    function seleccionarTipoEstructura(tipo) {
        tipoSeleccionado = tipo;
        paginaEstructura = 1;
        tipoEstructura.textContent = tiposEstructura[tipo].titulo;
        document.getElementById('nuevo_registro_estructura_admin').textContent = tiposEstructura[tipo].accion;
        document.querySelectorAll('[data-tipo-estructura]').forEach(boton => {
            boton.setAttribute('aria-pressed', String(boton.dataset.tipoEstructura === tipo));
        });
        cargarEstructuras();
    }

    document.querySelectorAll('[data-tipo-estructura]').forEach(boton => {
        boton.addEventListener('click', () => seleccionarTipoEstructura(boton.dataset.tipoEstructura));
    });
    document.getElementById('nuevo_registro_estructura_admin').addEventListener('click', () => {
        configurarDialogoEstructura(tipoSeleccionado);
    });
    filtrosEstructura.addEventListener('submit', evento => {
        evento.preventDefault();
        paginaEstructura = 1;
        cargarEstructuras();
    });
    filtrosEstructura.elements.estado.addEventListener('change', () => {
        paginaEstructura = 1;
        cargarEstructuras();
    });
    anteriorEstructura.addEventListener('click', () => {
        if (paginaEstructura > 1) { paginaEstructura--; cargarEstructuras(); }
    });
    siguienteEstructura.addEventListener('click', () => {
        paginaEstructura++;
        cargarEstructuras();
    });
    document.getElementById('actualizar_infraestructura_admin').addEventListener('click', cargarEstructuras);
    filasEstructura.addEventListener('click', async evento => {
        const boton = evento.target.closest('button[data-accion]');
        if (!boton) return;
        const registro = registrosEstructura.find(item => String(item.id) === boton.dataset.id);
        if (!registro) return;
        if (boton.dataset.accion === 'editar_estructura') {
            configurarDialogoEstructura(tipoSeleccionado, registro);
            return;
        }
        const activo = !esActivoEstructura(registro);
        if (!activo && !window.confirm('Se archivará el registro sin borrar su información. ¿Continuar?')) return;
        boton.disabled = true;
        const datos = new FormData();
        datos.set('tipo', tipoSeleccionado);
        datos.set('id', registro.id);
        datos.set('version', registro.version);
        datos.set('activo', String(activo));
        try {
            const resultado = await cambiarEstadoEstructuraAdmin(datos);
            await cargarEstructuras();
            mensajeAdmin(mensajeEstructura, resultado.mensaje, 'exito');
            notificarAdmin('infraestructura');
        } catch (error) {
            mensajeAdmin(mensajeEstructura, error.message, 'error');
            boton.disabled = false;
        }
    });
    formularioEstructura.addEventListener('submit', async evento => {
        evento.preventDefault();
        if (modalEstructura.ocupado || !formularioEstructura.reportValidity()) return;
        const datos = new FormData(formularioEstructura);
        datos.set('accion', 'guardar');
        modalEstructura.bloquear(true);
        const estado = document.getElementById('mensaje_dialogo_estructura_admin');
        mensajeAdmin(estado, 'Guardando...');
        try {
            const resultado = await guardarEstructuraAdmin(datos);
            modalEstructura.dialogo.close();
            await cargarEstructuras();
            mensajeAdmin(mensajeEstructura, resultado.mensaje, 'exito');
            notificarAdmin('infraestructura');
        } catch (error) {
            mensajeAdmin(estado, error.message, 'error');
        } finally {
            modalEstructura.bloquear(false);
        }
    });
    cargarEstructuras();
    cargar();
}
