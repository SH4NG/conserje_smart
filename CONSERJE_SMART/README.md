# Conserje Smart

## 1. Descripción

Conserje Smart es una plataforma web en desarrollo para apoyar la gestión diaria de condominios. El sistema organiza funcionalidades para administradores, conserjes y residentes, incluyendo acceso, registro de visitas, paquetería, infraestructura y bitácora.

El proyecto separa las vistas y recursos del frontend de los servicios PHP del backend. La interfaz utiliza PHP, HTML, CSS y JavaScript; la aplicación utiliza PostgreSQL en Supabase para sus datos.

## 2. Tecnologías

- PHP 8.0 o superior.
- Apache para servir las páginas PHP.
- PostgreSQL en Supabase como base de datos de la aplicación, tanto en local como en Render.
- Docker para levantar la aplicación con la imagen incluida.
- Composer y PHPUnit 9.6 para las pruebas automatizadas.
- n8n como integración opcional para el análisis de novedades de bitácora.

> El archivo `base_datos/conserje_smart_bd.sql` es un volcado histórico de MySQL y no forma parte del flujo actual. La aplicación usa Supabase/PostgreSQL; no importes ese archivo.

## 3. Requisitos previos

### Opción recomendada: Docker

- Git.
- Docker Desktop iniciado.
- Acceso a un proyecto Supabase de desarrollo con el esquema requerido por la aplicación.

### Opción alternativa: XAMPP

- XAMPP con Apache y PHP 8.0 o superior.
- Extensión PHP `pdo_pgsql` habilitada.
- Acceso a un proyecto Supabase de desarrollo con el esquema requerido por la aplicación.

Composer es necesario para instalar y ejecutar PHPUnit; no es necesario para servir la aplicación con Docker.

## 4. Ejecución local con Docker

1. Instala Git y Docker Desktop, e inicia Docker Desktop.
2. Clona el repositorio desde GitHub:

   ```powershell
   git clone https://github.com/SH4NG/conserje_smart.git
   cd conserje_smart
   ```

3. Crea el archivo local de configuración a partir de la plantilla:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Si también ejecutarás las pruebas, instala las dependencias de desarrollo:

   ```powershell
   composer install
   ```

   No necesitas Composer para levantar la web con Docker.

5. Edita `.env` y completa `SUPABASE_DB_HOST`, `SUPABASE_DB_USER` y `SUPABASE_DB_PASSWORD` con los datos de una base de **desarrollo** autorizada. Mantén el puerto `5432` y la base `postgres` salvo que tu configuración de Supabase indique otros valores. No uses credenciales de producción ni subas `.env` a GitHub.
6. Construye la imagen desde la raíz del proyecto:

   ```powershell
   docker build -t conserje-smart .
   ```

7. Inicia el servidor:

   ```powershell
   docker run --rm --name conserje-smart --env-file .env -p 10000:10000 conserje-smart
   ```

8. Abre la página principal:

   [http://localhost:10000/conserje_smart/conserje-smart-frontend/php/pagina_inicio/pagina_inicio.php](http://localhost:10000/conserje_smart/conserje-smart-frontend/php/pagina_inicio/pagina_inicio.php)

   Para ir directamente al acceso:

   [http://localhost:10000/conserje_smart/conserje-smart-frontend/php/inicio_sesion/inicio_sesion.php](http://localhost:10000/conserje_smart/conserje-smart-frontend/php/inicio_sesion/inicio_sesion.php)

La imagen instala PHP 8.3, Apache y la extensión PDO para PostgreSQL. Docker pasa las variables del archivo `.env` al contenedor mediante `--env-file`; PHP/XAMPP no carga archivos `.env` por sí solo.

## 5. Ejecución local con XAMPP

1. Clona el repositorio en `C:\xampp\htdocs\conserje_smart`. El nombre y la ubicación de la carpeta son importantes porque las rutas del frontend usan `/conserje_smart/`.
2. Enciende Apache desde el panel de XAMPP.
3. Configura `SUPABASE_DB_HOST`, `SUPABASE_DB_PORT`, `SUPABASE_DB_NAME`, `SUPABASE_DB_USER` y `SUPABASE_DB_PASSWORD` en el entorno de Apache. Una alternativa local es declararlas con `SetEnv` en la configuración local de Apache y reiniciar Apache. No guardes contraseñas en archivos versionados.
4. Abre la página principal:

   [http://localhost/conserje_smart/conserje-smart-frontend/php/pagina_inicio/pagina_inicio.php](http://localhost/conserje_smart/conserje-smart-frontend/php/pagina_inicio/pagina_inicio.php)

La página de inicio puede abrirse sin conexión a la base, pero el acceso y los módulos que consultan datos requieren las variables y el esquema de desarrollo correctos. En local, XAMPP solo ejecuta Apache/PHP; la base de datos permanece en Supabase.

## 6. Variables de entorno

`.env.example` contiene los nombres de las variables de ejecución, sin secretos. Para Docker, copia el archivo a `.env` y completa los valores localmente. Para XAMPP, configura las mismas variables en el entorno de Apache; crear `.env` por sí solo no hace que PHP lo lea.

Tanto el entorno local como Render se conectan a Supabase por SSL; no se inicia una base de datos local. Usa un proyecto de desarrollo autorizado en local y no incluyas credenciales en GitHub. Las variables de `N8N_*`, `VISITA_APP_MOVIL_URL` y `CONSERJE_URL_PUBLICA` son opcionales para sus respectivas integraciones.

## 7. Despliegue en Render

Render ejecuta la misma aplicación Docker y se conecta al proyecto Supabase mediante las variables `SUPABASE_DB_HOST`, `SUPABASE_DB_PORT`, `SUPABASE_DB_NAME`, `SUPABASE_DB_USER` y `SUPABASE_DB_PASSWORD`.

Configura esas variables en el panel de Render, en **Environment** del servicio web. No subas el archivo `.env` ni guardes las credenciales en el repositorio. Render define la variable `PORT`; el contenedor la utiliza para iniciar Apache.

## 8. Pruebas automatizadas

Desde la raíz del repositorio, instala las dependencias de desarrollo:

```powershell
composer install
```

Ejecuta las pruebas unitarias:

```powershell
vendor\bin\phpunit tests\Unit\pruebas_unitarias
```

Las pruebas de integración necesitan acceso a un proyecto Supabase **exclusivo para pruebas**. Configura en la misma terminal las variables `TEST_SUPABASE_DB_HOST`, `TEST_SUPABASE_DB_PORT`, `TEST_SUPABASE_DB_NAME`, `TEST_SUPABASE_DB_USER`, `TEST_SUPABASE_DB_PASSWORD`, `TEST_SUPABASE_PROJECT_REF` y `TEST_DB_CONFIRMATION`. Esta última debe tener exactamente el valor `conserje_smart_test`. La referencia del proyecto debe coincidir con el host o el usuario configurado.

Una vez configuradas, ejecuta:

```powershell
vendor\bin\phpunit tests\Integration\pruebas_integracion
```

En un proyecto de pruebas nuevo y vacío, ejecuta una sola vez [`tests/Integration/pruebas_integracion/00_esquema_base.sql`](tests/Integration/pruebas_integracion/00_esquema_base.sql). Crea el esquema mínimo para las pruebas de infraestructura, residentes, visitas y paquetería, y habilita RLS. Este esquema no reemplaza el esquema completo requerido por la aplicación. No lo ejecutes en producción ni vuelvas a ejecutarlo en una base que ya tenga ese esquema. Las pruebas usan transacciones para revertir sus datos ficticios. Si PHPUnit muestra `Skipped`, revisa las variables `TEST_*` de esa misma terminal.

## 9. Estructura principal

```text
conserje-smart-frontend/   Vistas PHP, CSS, JavaScript e imágenes
conserje-smart-backend/    Servicios y lógica PHP del backend
conserje-smart-ia/         Flujo e infraestructura opcional de n8n
base_datos/                Esquemas y migraciones de bases de datos
tests/                     Pruebas unitarias y de integración
```

Las páginas PHP reutilizan componentes mediante `include`; los recursos CSS y JavaScript se organizan en carpetas paralelas por módulo.

## 10. Equipo

| Integrante | Responsabilidades |
| --- | --- |
| Ángel Hernández | Líder de proyecto y desarrollador |
| Wildo Pérez | Desarrollador y QA |
| Nicolás Saavedra | Diseño UI y desarrollo |

Los perfiles funcionales de la aplicación son independientes de los roles del equipo.

## 11. Metodología

El equipo utiliza Scrum y organiza el trabajo por módulos y funcionalidades. Las tareas se priorizan en el Product Backlog y se desarrollan progresivamente en sprints, con revisiones y ajustes continuos.
