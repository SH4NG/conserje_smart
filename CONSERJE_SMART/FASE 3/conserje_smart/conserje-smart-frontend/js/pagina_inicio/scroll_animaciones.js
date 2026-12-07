// TITULO 1 ANIMAR LAS SECCIONES AL ENTRAR Y SALIR DE PANTALLA
(() => {
    if (!('IntersectionObserver' in window)) return;

    const movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)');
    const secciones = document.querySelectorAll('.landing-wrapper .seccion-animada');
    const observador = new IntersectionObserver((entradas) => {
        for (const entrada of entradas) {
            entrada.target.classList.toggle('visible', entrada.isIntersecting);
        }
    }, { threshold: 0.15 });

    function configurarAnimaciones() {
        observador.disconnect();
        const activar = !movimientoReducido.matches;
        for (const seccion of secciones) {
            seccion.classList.toggle('animacion_preparada', activar);
            if (activar) {
                observador.observe(seccion);
            } else {
                seccion.classList.remove('visible');
            }
        }
    }

    movimientoReducido.addEventListener('change', configurarAnimaciones);
    configurarAnimaciones();
})();
