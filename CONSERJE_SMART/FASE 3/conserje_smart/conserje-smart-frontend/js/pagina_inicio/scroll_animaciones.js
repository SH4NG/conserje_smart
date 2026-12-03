document.addEventListener('DOMContentLoaded', function() {
    const secciones = document.querySelectorAll('.seccion-animada');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                // Si la sección ENTRA en pantalla, la mostramos
                entry.target.classList.add('visible');
            } else {
                // Si la sección SALE de la pantalla, la ocultamos de nuevo
                entry.target.classList.remove('visible');
            }
        });
    }, { 
        // threshold: 0.15 significa que se activa cuando el 15% de la sección es visible.
        // Puedes ajustarlo a 0.1 o 0.2 según tu gusto.
        threshold: 0.15 
    });
    
    secciones.forEach(s => observer.observe(s));
});