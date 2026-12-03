document.addEventListener('DOMContentLoaded', function() {
    const elementosParallax = document.querySelectorAll('[data-speed]');
    let ticking = false;

    window.addEventListener('scroll', function() {
        if (!ticking) {
            window.requestAnimationFrame(function() {
                moverElementos();
                ticking = false;
            });
            ticking = true;
        }
    });

    function moverElementos() {
        let scrollY = window.scrollY;

        elementosParallax.forEach(elemento => {
            const velocidad = parseFloat(elemento.getAttribute('data-speed'));
            // Calculamos el desplazamiento basado en el scroll actual
            const desplazamiento = scrollY * velocidad;
            // Aplicamos la transformación. Si subes, el valor se resta y se mueve al revés.
            elemento.style.transform = `translateY(${desplazamiento}px)`;
        });
    }
});