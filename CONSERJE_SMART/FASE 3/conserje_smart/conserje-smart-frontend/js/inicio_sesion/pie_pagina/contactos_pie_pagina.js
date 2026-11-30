(() => {
    // TITULO 1 CONFIRMAR ENVIO DE CORREO
    const enlaceCorreo = document.querySelector('.contactos_pie_pagina .btn_contactos1[href^="mailto:"]');
    const dialogo = document.createElement('dialog');

    if (enlaceCorreo && typeof dialogo.showModal === 'function') {
        dialogo.className = 'dialogo_correo_pie_pagina';
        dialogo.setAttribute('aria-labelledby', 'titulo_correo_pie_pagina');
        dialogo.setAttribute('aria-describedby', 'destinatario_correo_pie_pagina');
        dialogo.innerHTML = `
            <div class="cabecera_correo_pie_pagina">
                <span class="icono_correo_pie_pagina" aria-hidden="true"></span>
                <h2 id="titulo_correo_pie_pagina">¿Quieres enviarnos un correo?</h2>
                <p id="destinatario_correo_pie_pagina"></p>
            </div>
            <div class="acciones_correo_pie_pagina">
                <a class="accion_correo_pie_pagina accion_correo_principal"
                   data-abrir-gmail target="_blank" rel="noopener noreferrer">Abrir Gmail</a>
                <a class="accion_correo_pie_pagina" data-abrir-correo>Usar mi app de correo</a>
            </div>
            <form class="cancelar_correo_pie_pagina" method="dialog">
                <button type="submit" autofocus>Cancelar</button>
            </form>
        `;

        const destinatario = enlaceCorreo.getAttribute('href').slice('mailto:'.length);
        const gmail = new URL('https://mail.google.com/mail/');
        gmail.search = new URLSearchParams({ view: 'cm', fs: '1', to: destinatario });

        dialogo.querySelector('#destinatario_correo_pie_pagina').textContent = destinatario;
        dialogo.querySelector('[data-abrir-gmail]').href = gmail.href;
        dialogo.querySelector('[data-abrir-correo]').href = enlaceCorreo.href;
        dialogo.addEventListener('click', (evento) => {
            if (evento.target.closest('a[href]')) {
                dialogo.close();
            }
        });

        document.body.append(dialogo);
        enlaceCorreo.setAttribute('aria-haspopup', 'dialog');
        enlaceCorreo.addEventListener('click', (evento) => {
            dialogo.showModal();
            evento.preventDefault();
        });
    }

    // TITULO 2 ABRIR WHATSAPP EN INICIO DE SESION
    document.querySelector('[data-whatsapp-contacto]')?.addEventListener('click', () => {
        window.location.href = 'https://wa.me/56920540915';
    });
})();
