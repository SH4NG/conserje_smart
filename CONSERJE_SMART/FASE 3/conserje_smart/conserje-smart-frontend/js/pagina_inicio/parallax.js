// TITULO 1 APLICAR PARALLAX EN PORTADA
(() => {
    const configuracion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    const elementos = [...document.querySelectorAll('.landing-wrapper [data-speed]')]
        .map(elemento => ({ elemento, velocidad: Number(elemento.dataset.speed) }))
        .filter(({ velocidad }) => Number.isFinite(velocidad));
    let cuadro = 0;

    function actualizar() {
        cuadro = 0;
        for (const { elemento, velocidad } of elementos) {
            const desplazamiento = window.scrollY * velocidad;
            elemento.style.setProperty('--desplazamiento-parallax', desplazamiento + 'px');
        }
    }

    function solicitarCuadro() {
        if (!cuadro) {
            cuadro = window.requestAnimationFrame(actualizar);
        }
    }

    // TITULO 2 AJUSTAR EL MOVIMIENTO SEGUN LA PREFERENCIA
    function configurar() {
        if (configuracion.matches && elementos.length) {
            window.addEventListener('scroll', solicitarCuadro, { passive: true });
            solicitarCuadro();
        } else {
            window.removeEventListener('scroll', solicitarCuadro);
            window.cancelAnimationFrame(cuadro);
            cuadro = 0;
            elementos.forEach(({ elemento }) => elemento.style.removeProperty('--desplazamiento-parallax'));
        }
    }

    configuracion.addEventListener('change', configurar);
    configurar();
})();
