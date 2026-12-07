<?php
// TITULO 1 PREPARAR LA CONSULTA DE ACTIVIDADES
require_once dirname(__DIR__, 3) . '/inicio_sesion/autentificacion/seguridad/perfil_usuarios/acceso_usuario.php';

function responderActividadesInicio(int $codigo, array $respuesta): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    responderActividadesInicio(405, ['exito' => false]);
}

// TITULO 2 USAR EL CONDOMINIO DE LA SESION DEL CONSERJE
iniciarSesionAcceso();
$idCondominio = filter_var($_SESSION['id_condominio_fk'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$idUsuario = filter_var($_SESSION['id_usuario'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (($_SESSION['estado'] ?? '') !== 'sesion_iniciada' || !$idCondominio || !$idUsuario) {
    responderActividadesInicio(401, ['exito' => false]);
}
if (($_SESSION['rol_usuario'] ?? '') !== 'conserje') {
    responderActividadesInicio(403, ['exito' => false]);
}
session_write_close();

// TITULO 3 REUNIR LAS ACTIVIDADES RECIENTES
// Visitas y Bitácora guardan hora de Santiago. Paquetería guarda hora UTC.
require_once dirname(__DIR__, 3) . '/base_datos/conexion_postgresql.php';

$sql = <<<'SQL'
WITH condominio_actual AS (
    SELECT CAST(? AS integer) AS id
), visitas_recientes AS (
    SELECT 'visita'::text AS tipo, v.id_visita AS id,
           v.fecha_hora_ingreso AT TIME ZONE 'America/Santiago' AS instante,
           v.nombre_visitante::text AS nombre, v.rut_visitante::text AS detalle,
           d.numero_departamento::text, d.torre_departamento::text, d.piso_departamento,
           NULL::text AS bandeja
    FROM visita v
    JOIN departamento d ON d.id_departamento = v.id_departamento_fk
        AND d.id_condominio_fk = v.id_condominio_fk
    WHERE v.id_condominio_fk = (SELECT id FROM condominio_actual)
    ORDER BY v.fecha_hora_ingreso DESC, v.id_visita DESC
    LIMIT 2
), recepciones_recientes AS (
    SELECT 'paquete_recibido'::text AS tipo, p.id_paquete AS id,
           p.fecha_recepcion AT TIME ZONE 'UTC' AS instante,
           p.empresa_envio::text AS nombre, NULL::text AS detalle,
           d.numero_departamento::text, d.torre_departamento::text, d.piso_departamento,
           CASE WHEN p.estado_paquete = 'Retirado' THEN 'retirados' ELSE 'pendientes' END AS bandeja
    FROM paquete p
    JOIN departamento d ON d.id_departamento = p.id_departamento_fk
        AND d.id_condominio_fk = p.id_condominio_fk
    WHERE p.id_condominio_fk = (SELECT id FROM condominio_actual) AND p.fecha_eliminacion IS NULL
    ORDER BY p.fecha_recepcion DESC, p.id_paquete DESC
    LIMIT 2
), retiros_recientes AS (
    SELECT 'paquete_retirado'::text AS tipo, p.id_paquete AS id,
           p.fecha_retiro AT TIME ZONE 'UTC' AS instante,
           p.empresa_envio::text AS nombre, NULL::text AS detalle,
           d.numero_departamento::text, d.torre_departamento::text, d.piso_departamento,
           'retirados'::text AS bandeja
    FROM paquete p
    JOIN departamento d ON d.id_departamento = p.id_departamento_fk
        AND d.id_condominio_fk = p.id_condominio_fk
    WHERE p.id_condominio_fk = (SELECT id FROM condominio_actual)
        AND p.estado_paquete = 'Retirado' AND p.fecha_retiro IS NOT NULL AND p.fecha_eliminacion IS NULL
    ORDER BY p.fecha_retiro DESC, p.id_paquete DESC
    LIMIT 2
), paquetes_recientes AS (
    SELECT * FROM recepciones_recientes
    UNION ALL
    SELECT * FROM retiros_recientes
    ORDER BY instante DESC, id DESC, tipo ASC
    LIMIT 2
), bitacora_reciente AS (
    SELECT 'bitacora'::text AS tipo, b.id_bitacora AS id,
           (b.fecha_novedad + b.hora_novedad) AT TIME ZONE 'America/Santiago' AS instante,
           b.titulo::text AS nombre,
           CASE WHEN char_length(b.descripcion) > 160 THEN left(b.descripcion, 159) || '…'
                ELSE b.descripcion END AS detalle,
           NULL::text AS numero_departamento, NULL::text AS torre_departamento,
           NULL::integer AS piso_departamento, NULL::text AS bandeja
    FROM bitacora b
    WHERE b.id_condominio_fk = (SELECT id FROM condominio_actual)
    ORDER BY b.fecha_novedad DESC, b.hora_novedad DESC, b.id_bitacora DESC
    LIMIT 2
)
SELECT tipo, id, to_char(instante AT TIME ZONE 'America/Santiago', 'YYYY-MM-DD HH24:MI:SS') AS fecha,
       nombre, detalle, numero_departamento, torre_departamento, piso_departamento, bandeja
FROM (
    SELECT * FROM visitas_recientes
    UNION ALL
    SELECT * FROM paquetes_recientes
    UNION ALL
    SELECT * FROM bitacora_reciente
) AS actividades
ORDER BY instante DESC, id DESC, tipo ASC
SQL;

// TITULO 4 ENTREGAR EL LISTADO DE ACTIVIDADES
try {
    $consulta = conectarBasePostgreSQL()->prepare($sql);
    $consulta->execute([$idCondominio]);
    responderActividadesInicio(200, ['exito' => true, 'datos' => $consulta->fetchAll()]);
} catch (Throwable $error) {
    error_log('No se pudieron consultar las actividades del inicio: ' . $error->getMessage());
    responderActividadesInicio(500, ['exito' => false]);
}
