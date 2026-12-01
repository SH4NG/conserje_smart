<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/** @return never */
function responderInfraestructuraConserje(bool $exito, string $mensaje, int $codigoHttp = 200, ?array $datos = null, ?array $paginacion = null): void
{
    http_response_code($codigoHttp);
    $respuesta = ['exito' => $exito, 'mensaje' => $mensaje];
    if ($datos !== null) {
        $respuesta['datos'] = $datos;
    }
    if ($paginacion !== null) {
        $respuesta['paginacion'] = $paginacion;
    }
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    responderInfraestructuraConserje(false, 'Método de solicitud no permitido.', 405);
}

$raizBackend = dirname(__DIR__, 6);
require_once $raizBackend . '/php/inicio_sesion/autentificacion/seguridad/perfil_usuarios/acceso_usuario.php';
iniciarSesionAcceso();

$idCondominio = filter_var($_SESSION['id_condominio_fk'] ?? null, FILTER_VALIDATE_INT);
if (
    ($_SESSION['estado'] ?? '') !== 'sesion_iniciada' ||
    ($_SESSION['rol_usuario'] ?? '') !== 'conserje' ||
    $idCondominio === false ||
    $idCondominio < 1
) {
    responderInfraestructuraConserje(false, 'Se requiere una sesión de conserje válida.', 401);
}

$tipo = $_GET['tipo'] ?? '';
$tiposValidos = ['departamentos', 'oficinas', 'estacionamientos', 'espacios_comunes'];
if (!is_string($tipo) || !in_array($tipo, $tiposValidos, true)) {
    responderInfraestructuraConserje(false, 'Selecciona una vista válida.', 400);
}

$buscar = $_GET['buscar'] ?? '';
if (
    !is_string($buscar) ||
    !preg_match('//u', $buscar) ||
    preg_match_all('/./us', $buscar, $caracteresBusqueda) === false ||
    count($caracteresBusqueda[0]) > 120
) {
    responderInfraestructuraConserje(false, 'El texto de búsqueda no es válido.', 400);
}
$buscar = trim($buscar);

$paginaTexto = $_GET['pagina'] ?? '1';
$pagina = is_string($paginaTexto) ? filter_var($paginaTexto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) : false;
if ($pagina === false) {
    responderInfraestructuraConserje(false, 'El número de página no es válido.', 400);
}

require_once $raizBackend . '/php/base_datos/conexion_postgresql.php';

try {
    $pdo = conectarBasePostgreSQL();
    $patron = '%' . $buscar . '%';
    $limite = 24;
    $registros = [];

    if ($tipo === 'departamentos') {
        $desde = 'FROM departamento d
            LEFT JOIN torre t
                ON t.id_torre = d.id_torre_fk
               AND t.id_condominio_fk = d.id_condominio_fk
            WHERE d.id_condominio_fk = ?';
        $parametros = [$idCondominio];
        if ($buscar !== '') {
            $desde .= ' AND (
                d.numero_departamento ILIKE ?
                OR d.torre_departamento ILIKE ?
                OR COALESCE(t.nombre, \'\') ILIKE ?
                OR EXISTS (
                    SELECT 1 FROM residente r
                    WHERE r.id_departamento_fk = d.id_departamento
                      AND r.id_condominio_fk = d.id_condominio_fk
                      AND r.activo = TRUE
                      AND concat_ws(\' \', r.nombre_residente, r.apellido_residente) ILIKE ?
                )
            )';
            array_push($parametros, $patron, $patron, $patron, $patron);
        }

        $consultaTotal = $pdo->prepare('SELECT COUNT(*) ' . $desde);
        $consultaTotal->execute($parametros);
        $total = (int) $consultaTotal->fetchColumn();
        $pagina = min($pagina, max(1, (int) ceil($total / $limite)));
        $consulta = $pdo->prepare(
            'SELECT d.id_departamento, d.numero_departamento, d.torre_departamento,
                    d.piso_departamento,
                    COALESCE(t.nombre, NULLIF(d.torre_departamento, \'\')) AS torre_nombre
             ' . $desde . '
             ORDER BY COALESCE(t.nombre, d.torre_departamento, \'\'),
                      d.piso_departamento NULLS LAST, d.numero_departamento, d.id_departamento
             LIMIT ? OFFSET ?'
        );
        $consulta->execute(array_merge($parametros, [$limite, ($pagina - 1) * $limite]));
        $registros = $consulta->fetchAll();

        if ($registros !== []) {
            $idsDepartamentos = array_map(static fn(array $fila): int => (int) $fila['id_departamento'], $registros);
            $marcadores = implode(',', array_fill(0, count($idsDepartamentos), '?'));
            $consultaResidentes = $pdo->prepare(
                'SELECT id_departamento_fk, nombre_residente, apellido_residente, tipo_residente
                 FROM residente
                 WHERE id_condominio_fk = ? AND activo = TRUE
                   AND id_departamento_fk IN (' . $marcadores . ')
                 ORDER BY apellido_residente, nombre_residente, id_residente'
            );
            $consultaResidentes->execute(array_merge([$idCondominio], $idsDepartamentos));
            $residentesPorDepartamento = [];
            foreach ($consultaResidentes->fetchAll() as $residente) {
                $idDepartamento = (int) $residente['id_departamento_fk'];
                $residentesPorDepartamento[$idDepartamento][] = [
                    'nombre' => $residente['nombre_residente'] . ' ' . $residente['apellido_residente'],
                    'tipo' => $residente['tipo_residente']
                ];
            }
            foreach ($registros as &$registro) {
                $registro['residentes'] = $residentesPorDepartamento[(int) $registro['id_departamento']] ?? [];
            }
            unset($registro);
        }
    } else {
        $definiciones = [
            'oficinas' => [
                'desde' => 'FROM oficina o WHERE o.id_condominio_fk = ? AND o.activo = TRUE',
                'buscar' => '(o.identificador ILIKE ? OR COALESCE(o.descripcion, \'\') ILIKE ?)',
                'columnas' => 'o.identificador, o.descripcion',
                'orden' => 'o.identificador, o.id_oficina',
                'busquedas' => 2
            ],
            'estacionamientos' => [
                'desde' => 'FROM estacionamiento e
                    INNER JOIN departamento d
                        ON d.id_departamento = e.id_departamento_fk
                       AND d.id_condominio_fk = e.id_condominio_fk
                    LEFT JOIN torre t
                        ON t.id_torre = d.id_torre_fk
                       AND t.id_condominio_fk = d.id_condominio_fk
                    WHERE e.id_condominio_fk = ? AND e.activo = TRUE',
                'buscar' => '(e.numero_estacionamiento ILIKE ? OR d.numero_departamento ILIKE ?
                    OR d.torre_departamento ILIKE ? OR COALESCE(t.nombre, \'\') ILIKE ?
                    OR COALESCE(e.descripcion, \'\') ILIKE ?)',
                'columnas' => 'e.numero_estacionamiento, e.descripcion,
                    d.numero_departamento, d.torre_departamento,
                    COALESCE(t.nombre, NULLIF(d.torre_departamento, \'\')) AS torre_nombre',
                'orden' => 'e.numero_estacionamiento, e.id_estacionamiento',
                'busquedas' => 5
            ],
            'espacios_comunes' => [
                'desde' => 'FROM espacio_comun e WHERE e.id_condominio_fk = ? AND e.activo = TRUE',
                'buscar' => '(e.nombre ILIKE ? OR COALESCE(e.descripcion, \'\') ILIKE ?)',
                'columnas' => 'e.nombre, e.capacidad, e.descripcion',
                'orden' => 'e.nombre, e.id_espacio_comun',
                'busquedas' => 2
            ]
        ];
        $definicion = $definiciones[$tipo];
        $desde = $definicion['desde'];
        $parametros = [$idCondominio];
        if ($buscar !== '') {
            $desde .= ' AND ' . $definicion['buscar'];
            $parametros = array_merge($parametros, array_fill(0, $definicion['busquedas'], $patron));
        }
        $consultaTotal = $pdo->prepare('SELECT COUNT(*) ' . $desde);
        $consultaTotal->execute($parametros);
        $total = (int) $consultaTotal->fetchColumn();
        $pagina = min($pagina, max(1, (int) ceil($total / $limite)));
        $consulta = $pdo->prepare(
            'SELECT ' . $definicion['columnas'] . ' ' . $desde .
            ' ORDER BY ' . $definicion['orden'] . ' LIMIT ? OFFSET ?'
        );
        $consulta->execute(array_merge($parametros, [$limite, ($pagina - 1) * $limite]));
        $registros = $consulta->fetchAll();
    }

    responderInfraestructuraConserje(
        true,
        'Infraestructura consultada.',
        200,
        ['registros' => $registros],
        [
            'pagina' => $pagina,
            'total' => $total,
            'hay_mas' => $pagina * $limite < $total
        ]
    );
} catch (Throwable $error) {
    error_log('No se pudo consultar la infraestructura del conserje: ' . $error->getMessage());
    responderInfraestructuraConserje(false, 'No se pudo cargar la información del condominio.', 500);
}
