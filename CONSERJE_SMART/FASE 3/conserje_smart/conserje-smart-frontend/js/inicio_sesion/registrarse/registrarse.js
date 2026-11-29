// TITULO 1 RESTAURAR EL ESTADO VISUAL AL VOLVER AL FORMULARIO
window.addEventListener('pageshow', () => {
    actualizarRequisitosContraseñaRegistrar();
    actualizarTituloRegistro();
    document.dispatchEvent(new CustomEvent('registro:restaurar'));
});
