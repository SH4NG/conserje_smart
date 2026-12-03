<?php // inicio.php - Landing Page Interactiva con Parallax y Deslizamiento ?>

<div class="landing-wrapper">
    
    <!-- HERO SECTION -->
    <section class="hero-premium seccion-animada">
        <div class="animated-background">
            <div class="glow glow-1" data-speed="0.05"></div>
            <div class="glow glow-2" data-speed="-0.05"></div>
        </div>

        <div class="hero-container">
            <div class="hero-badge animar-entrada">Nueva era en gestión de condominios</div>
            <h1 class="hero-title-xl animar-entrada delay-1">TE DAMOS LA<br><span class="text-gradient">BIENVENIDA</span></h1>
            <p class="hero-description animar-entrada delay-2">Centraliza visitas, paquetería y bitácoras. La plataforma que digitaliza la operación y le da superpoderes a tu conserje.</p>
            <div class="hero-actions animar-entrada delay-3">
                <a href="#quienes-somos" class="btn-primary-lg">Comenzar ahora</a>
                <a href="#consultas" class="btn-secondary-lg">Contacto</a>
            </div>
        </div>
        <div class="hero-visual animar-entrada delay-4">
            <div class="image-glow" data-speed="0.08">
                <img src="/conserje_smart/conserje-smart-frontend/imagenes/pagina_inicio/inicio/Logo_conserje_smart.png" alt="Conserje Smart" class="hero-logo">
            </div>
        </div>
    </section>

    <!-- SECCIONES DE CONTENIDO -->
    <div class="content-sections">
        
        <!-- QUIENES SOMOS (Desliza desde la Izquierda) -->
        <section class="section-premium seccion-animada slide-left" id="quienes-somos">
            <div class="container">
                <div class="section-grid">
                    <div class="section-info">
                        <span class="section-label" data-speed="0.02">01 / Quiénes Somos</span>
                        <h2 class="section-heading parallax-text" data-speed="0.01">Nacimos en la<br>conserjería.</h2>
                        <div class="glass-card">
                            <?php include __DIR__ . '/quienes_somos/quienes_somos.php'; ?>
                        </div>
                    </div>
                    <div class="section-graphic">
                        <div class="graphic-circle flotar" data-speed="0.06"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- NUESTRO OBJETIVO (Desliza desde la Derecha) -->
        <section class="section-premium seccion-animada slide-right bg-alt" id="nuestro-objetivo">
            <div class="container">
                <div class="section-grid reverse">
                    <div class="section-info">
                        <span class="section-label" data-speed="0.02">02 / El Objetivo</span>
                        <h2 class="section-heading parallax-text" data-speed="0.01">Claridad operativa.</h2>
                        <div class="glass-card">
                            <?php include __DIR__ . '/nuestro_objetivo/nuestro_objetivo.php'; ?>
                        </div>
                    </div>
                    <div class="section-graphic">
                        <div class="graphic-square rotar" data-speed="0.05"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- NUESTRA VISIÓN (Desliza desde la Izquierda) -->
        <section class="section-premium seccion-animada slide-left" id="nuestra-vision">
            <div class="container">
                <div class="section-grid">
                    <div class="section-info">
                        <span class="section-label" data-speed="0.02">03 / La Visión</span>
                        <h2 class="section-heading parallax-text" data-speed="0.01">Futuro conectado.</h2>
                        <div class="glass-card">
                            <?php include __DIR__ . '/nuestra_vision/nuestra_vision.php'; ?>
                        </div>
                    </div>
                    <div class="section-graphic">
                        <div class="graphic-triangle flotar" data-speed="0.07"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CONSULTAS (Desliza desde la Derecha) -->
        <section class="section-cta seccion-animada slide-right" id="consultas">
            <div class="container text-center">
                <h2 class="cta-heading animar-entrada">¿Hablamos?</h2>
                <div class="glass-card cta-card animar-entrada delay-1">
                    <?php include __DIR__ . '/consultas/consultas.php'; ?>
                </div>
            </div>
        </section>

    </div>
</div>