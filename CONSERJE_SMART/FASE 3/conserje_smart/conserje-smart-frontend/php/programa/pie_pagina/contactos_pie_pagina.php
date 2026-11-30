<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    
    <div class="contactos_pie_pagina" id="contactos_pie_pagina">
        CONTACTOS
        <a class="btn_contactos1" id="btn_contactos1" href="mailto:contacto.conserjesmart@gmail.com">
            <img class="Icono_contacto_correo" src="/conserje_smart/conserje-smart-frontend/imagenes/inicio_sesion/pie_pagina/Icono_contacto_correo.png" alt="">
            contacto.conserjesmart@gmail.com
        </a>
        <div class="btn_contactos2" id="btn_contactos2">
            <img class="Icono_contacto_whatsapp" src="/conserje_smart/conserje-smart-frontend/imagenes/inicio_sesion/pie_pagina/Icono_contacto_whatsapp.png" alt="WhatsApp">
            +56 9 12345678
        </div>
        <a class="btn_contactos3" id="btn_contactos3" href="https://www.instagram.com/conserje_smart/">
            <img class="Icono_contacto_instagram" src="/conserje_smart/conserje-smart-frontend/imagenes/inicio_sesion/pie_pagina/Icono_contacto_instagram.png" alt="">
            @conserje_smart
        </a>
    </div>

    <!-- TITULO ESTILOS DEL DIALOGO DE CORREO -->
    <link rel="stylesheet" href="/conserje_smart/conserje-smart-frontend/css/inicio_sesion/pie_pagina/contactos_pie_pagina.css?v=<?= filemtime(dirname(__DIR__, 3) . '/css/inicio_sesion/pie_pagina/contactos_pie_pagina.css'); ?>">

    <!-- TITULO FUNCIONES DE CONTACTO PIE PAGINA -->
    <script><?php include __DIR__ . '/../../../js/inicio_sesion/pie_pagina/contactos_pie_pagina.js'; ?></script>
</body>
</html>