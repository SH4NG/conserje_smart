<!-- TITULO 1 CONTENIDO MENU BITACORA -->
<div class="contenido_menu" id="contenido_menu">
    <h2 id="titulo_menu_bitacora">Nueva novedad</h2>

    <!-- TITULO 2 ETIQUETA DE NOVEDAD -->
    <label class="texto_contenido_menu" id="texto_contenido_menu" for="input_novedad">
        Describe lo que ocurrió
    </label>

    <!-- TITULO 3 CAMPO NOVEDAD -->
    <div class="campo_novedad" id="campo_novedad">
        <textarea class="input_novedad" id="input_novedad" rows="6"
            placeholder="Incluye la hora, el lugar y lo que pasó."></textarea>
    </div>

    <!-- TITULO 4 BOTON ESTRUCTURAR IA -->
    <button class="boton_estructurar_ia" id="boton_estructurar_ia" type="button" aria-controls="contenido_vista_previa">
        Estructurar con IA
    </button>

    <!-- TITULO 5 ESTADO DEL ANALISIS -->
    <p id="estado_analisis_novedad" role="status"></p>
</div>

<script src="/conserje_smart/conserje-smart-frontend/js/programa/conserje/inicio_conserje/modulos/bitacora/menu_bitacora.js"></script>
