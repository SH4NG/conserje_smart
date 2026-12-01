<?php

require_once __DIR__ . '/../../autorizaciones/backend_autorizaciones/comun_admin.php';

function rutResidenteInfraestructuraAdmin(string $valor): ?string
{
    $rut = strtoupper((string) preg_replace('/[.\s-]/u', '', $valor));
    if (!preg_match('/^([0-9]{1,8})([0-9K])$/D', $rut, $partes) || (int) $partes[1] < 1) {
        return null;
    }
    $base = ltrim($partes[1], '0');
    $suma = 0;
    $factor = 2;
    for ($indice = strlen($base) - 1; $indice >= 0; $indice--) {
        $suma += (int) $base[$indice] * $factor;
        $factor = $factor === 7 ? 2 : $factor + 1;
    }
    $resto = 11 - ($suma % 11);
    $digito = $resto === 11 ? '0' : ($resto === 10 ? 'K' : (string) $resto);
    return $partes[2] === $digito ? $base . '-' . $digito : null;
}

function departamentoEstructuraAdmin(PDO $bd, int $id, int $condominio): bool
{
    return consultarAdmin(
        $bd,
        'SELECT 1 FROM departamento WHERE id_departamento = ? AND id_condominio_fk = ?',
        [$id, $condominio]
    )->fetchColumn() !== false;
}

function validarVersionEstructuraAdmin(PDO $bd, array $fila, string $version): void
{
    if (!hash_equals(versionInfraAdmin($fila), $version)) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        responderAdmin(false, 'El registro cambió. Actualiza la lista antes de editarlo.', 409);
    }
}

function responderConflictoArrendatarioAdmin(PDO $bd, PDOException $error): void
{
    $sqlState = $error->errorInfo[0] ?? $error->getCode();
    if ($sqlState === '23505' && strpos($error->getMessage(), 'uq_residente_arrendatario_activo_por_departamento') !== false) {
        if ($bd->inTransaction()) {
            $bd->rollBack();
        }
        responderAdmin(false, 'Este departamento ya tiene un arrendatario activo. Desactiva al actual antes de asignar otro.', 409);
    }
    throw $error;
}

function consultarFilaEstructuraAdmin(PDO $bd, string $tipo, int $id, int $condominio, bool $bloquear = false): ?array
{
    $consultas = [
        'estacionamientos' => [
            'sql' => 'SELECT e.id_estacionamiento AS id, e.numero_estacionamiento AS identificador,
                    e.descripcion, e.activo, e.id_departamento_fk,
                    d.numero_departamento, d.torre_departamento
                 FROM estacionamiento e
                 INNER JOIN departamento d
                    ON d.id_departamento = e.id_departamento_fk
                   AND d.id_condominio_fk = e.id_condominio_fk
                 WHERE e.id_estacionamiento = ? AND e.id_condominio_fk = ?',
            'tabla' => 'e'
        ],
        'oficinas' => [
            'sql' => 'SELECT e.id_oficina AS id, e.identificador, e.descripcion, e.activo
                 FROM oficina e WHERE e.id_oficina = ? AND e.id_condominio_fk = ?',
            'tabla' => 'e'
        ],
        'espacios_comunes' => [
            'sql' => 'SELECT e.id_espacio_comun AS id, e.nombre AS identificador,
                    e.capacidad, e.descripcion, e.activo
                 FROM espacio_comun e WHERE e.id_espacio_comun = ? AND e.id_condominio_fk = ?',
            'tabla' => 'e'
        ],
        'residentes' => [
            'sql' => 'SELECT e.id_residente AS id, e.rut_residente AS rut,
                    e.nombre_residente AS nombre, e.apellido_residente AS apellido,
                    e.telefono_residente AS telefono, e.correo_residente AS correo,
                    e.id_departamento_fk, d.numero_departamento, d.torre_departamento,
                    e.tipo_residente, e.activo
                 FROM residente e
                 INNER JOIN departamento d
                    ON d.id_departamento = e.id_departamento_fk
                   AND d.id_condominio_fk = e.id_condominio_fk
                 WHERE e.id_residente = ? AND e.id_condominio_fk = ?',
            'tabla' => 'e'
        ]
    ];
    $consulta = $consultas[$tipo];
    $sql = $consulta['sql'] . ($bloquear ? ' FOR UPDATE OF ' . $consulta['tabla'] : '');
    $fila = consultarAdmin($bd, $sql, [$id, $condominio])->fetch();
    return $fila ?: null;
}

$metodoEstructuras = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($metodoEstructuras, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    responderAdmin(false, 'Método no permitido.', 405);
}

ejecutarAdmin($metodoEstructuras, function (PDO $bd, int $condominio): void {
    $tipo = $metodo = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        $tipo = $_GET['tipo'] ?? '';
        $metodo = 'GET';
    } else {
        $tipo = textoAdmin('tipo', 30, true);
        $metodo = 'POST';
    }
    $tipos = ['estacionamientos', 'oficinas', 'espacios_comunes', 'residentes', 'departamentos'];
    if (!is_string($tipo) || !in_array($tipo, $tipos, true)) {
        responderAdmin(false, 'Selecciona un tipo de estructura válido.', 400);
    }

    if ($metodo === 'GET') {
        if ($tipo === 'departamentos') {
            $departamentos = consultarAdmin(
                $bd,
                'SELECT id_departamento, id_torre_fk, torre_departamento,
                        numero_departamento, piso_departamento
                 FROM departamento WHERE id_condominio_fk = ?
                 ORDER BY torre_departamento, piso_departamento NULLS LAST,
                          numero_departamento, id_departamento',
                [$condominio]
            )->fetchAll();
            responderAdmin(true, 'Departamentos consultados.', 200, $departamentos);
        }

        [$pagina, $buscar, $limite, $offset] = paginacionAdmin();
        $estado = $_GET['estado'] ?? 'todos';
        if (!is_string($estado) || !in_array($estado, ['todos', 'activos', 'inactivos'], true)) {
            responderAdmin(false, 'Filtro de estado no válido.', 400);
        }
        $definiciones = [
            'estacionamientos' => [
                'desde' => 'FROM estacionamiento e
                    INNER JOIN departamento d
                        ON d.id_departamento = e.id_departamento_fk
                       AND d.id_condominio_fk = e.id_condominio_fk
                    WHERE e.id_condominio_fk = ?
                      AND (e.numero_estacionamiento ILIKE ? OR d.numero_departamento ILIKE ? OR d.torre_departamento ILIKE ?)',
                'columnas' => "e.id_estacionamiento AS id, e.numero_estacionamiento AS identificador,
                        e.descripcion, e.activo, e.id_departamento_fk,
                    d.numero_departamento, d.torre_departamento",
                'orden' => 'e.numero_estacionamiento, e.id_estacionamiento',
                'busquedas' => 3
            ],
            'oficinas' => [
                'desde' => 'FROM oficina e
                    WHERE e.id_condominio_fk = ? AND e.identificador ILIKE ?',
                'columnas' => 'e.id_oficina AS id, e.identificador, e.descripcion, e.activo',
                'orden' => 'e.identificador, e.id_oficina',
                'busquedas' => 1
            ],
            'espacios_comunes' => [
                'desde' => 'FROM espacio_comun e
                    WHERE e.id_condominio_fk = ? AND (e.nombre ILIKE ? OR COALESCE(e.descripcion, \'\') ILIKE ?)',
                'columnas' => "e.id_espacio_comun AS id, e.nombre AS identificador,
                    e.capacidad, e.descripcion, e.activo",
                'orden' => 'e.nombre, e.id_espacio_comun',
                'busquedas' => 2
            ],
            'residentes' => [
                'desde' => 'FROM residente e
                    INNER JOIN departamento d
                        ON d.id_departamento = e.id_departamento_fk
                       AND d.id_condominio_fk = e.id_condominio_fk
                    WHERE e.id_condominio_fk = ?
                      AND (e.rut_residente ILIKE ? OR e.nombre_residente ILIKE ?
                           OR e.apellido_residente ILIKE ? OR d.numero_departamento ILIKE ?)',
                'columnas' => "e.id_residente AS id, e.rut_residente AS rut,
                    e.nombre_residente AS nombre, e.apellido_residente AS apellido,
                    e.telefono_residente AS telefono, e.correo_residente AS correo,
                    e.id_departamento_fk, d.numero_departamento, d.torre_departamento,
                    e.tipo_residente, e.activo",
                'orden' => 'e.apellido_residente, e.nombre_residente, e.id_residente',
                'busquedas' => 4
            ]
        ];
        $definicion = $definiciones[$tipo];
        $desde = $definicion['desde'];
        $valores = array_merge([$condominio], array_fill(0, $definicion['busquedas'], $buscar));
        if ($estado !== 'todos') {
            $desde .= ' AND e.activo = ?';
            $valores[] = $estado === 'activos';
        }
        $total = (int) consultarAdmin($bd, 'SELECT COUNT(*) ' . $desde, $valores)->fetchColumn();
        $filas = consultarAdmin(
            $bd,
            'SELECT ' . $definicion['columnas'] . ' ' . $desde .
                ' ORDER BY ' . $definicion['orden'] . ' LIMIT ? OFFSET ?',
            array_merge($valores, [$limite, $offset])
        )->fetchAll();
        foreach ($filas as &$fila) {
            $fila['version'] = versionInfraAdmin($fila);
        }
        unset($fila);
        $departamentos = consultarAdmin(
            $bd,
            'SELECT id_departamento, id_torre_fk, torre_departamento,
                    numero_departamento, piso_departamento
             FROM departamento WHERE id_condominio_fk = ?
             ORDER BY torre_departamento, piso_departamento NULLS LAST,
                      numero_departamento, id_departamento',
            [$condominio]
        )->fetchAll();
        responderAdmin(true, 'Estructuras consultadas.', 200, [
            'registros' => $filas,
            'departamentos' => $departamentos
        ], [
            'pagina' => $pagina,
            'total' => $total,
            'hay_mas' => $offset + $limite < $total
        ]);
    }

    $accion = textoAdmin('accion', 20, true);
    if ($tipo === 'departamentos' || !in_array($accion, ['guardar', 'estado'], true)) {
        responderAdmin(false, 'Operación no disponible.', 400);
    }

    $tablas = [
        'estacionamientos' => ['tabla' => 'estacionamiento', 'id' => 'id_estacionamiento'],
        'oficinas' => ['tabla' => 'oficina', 'id' => 'id_oficina'],
        'espacios_comunes' => ['tabla' => 'espacio_comun', 'id' => 'id_espacio_comun'],
        'residentes' => ['tabla' => 'residente', 'id' => 'id_residente']
    ];
    $tabla = $tablas[$tipo]['tabla'];
    $columnaId = $tablas[$tipo]['id'];
    $idTexto = textoAdmin('id', 20);
    $id = $idTexto === '' ? null : enteroAdmin($idTexto);
    if ($idTexto !== '' && !$id) {
        responderAdmin(false, 'El identificador no es válido.', 400);
    }

    if ($accion === 'estado') {
        if (!$id) {
            responderAdmin(false, 'Selecciona un registro válido.', 400);
        }
        $activoTexto = textoAdmin('activo', 5, true);
        $version = textoAdmin('version', 64, true);
        if (!in_array($activoTexto, ['true', 'false'], true)) {
            responderAdmin(false, 'El estado solicitado no es válido.', 400);
        }
        $bd->beginTransaction();
        $fila = consultarFilaEstructuraAdmin($bd, $tipo, $id, $condominio, true);
        if (!$fila) {
            $bd->rollBack();
            responderAdmin(false, 'El registro no pertenece a tu condominio.', 404);
        }
        validarVersionEstructuraAdmin($bd, $fila, $version);
        try {
            consultarAdmin(
                $bd,
                "UPDATE {$tabla} SET activo = ?, actualizado_en = timezone('UTC', now())
                 WHERE {$columnaId} = ? AND id_condominio_fk = ?",
                [$activoTexto === 'true', $id, $condominio]
            );
        } catch (PDOException $error) {
            responderConflictoArrendatarioAdmin($bd, $error);
        }
        $bd->commit();
        responderAdmin(true, $activoTexto === 'true' ? 'Registro activado.' : 'Registro archivado.', 200);
    }

    $valoresGuardar = [];
    if ($tipo === 'estacionamientos') {
        $identificador = textoAdmin('identificador', 20, true);
        $idDepartamento = enteroAdmin($_POST['id_departamento'] ?? null);
        $descripcion = textoAdmin('descripcion', 500);
        if (!$idDepartamento || !preg_match('/^[\p{L}\p{N}_.\/ -]{1,20}$/uD', $identificador)
            || !departamentoEstructuraAdmin($bd, $idDepartamento, $condominio)) {
            responderAdmin(false, 'Ingresa un número válido y un departamento de tu condominio.', 400);
        }
        $valoresGuardar = [$identificador, $descripcion, $idDepartamento];
    } elseif ($tipo === 'oficinas') {
        $identificador = textoAdmin('identificador', 40, true);
        $descripcion = textoAdmin('descripcion', 500);
        if (!preg_match('/^[\p{L}\p{N}_.\/ -]{1,40}$/uD', $identificador)) {
            responderAdmin(false, 'Ingresa un nombre o identificación válida para la oficina.', 400);
        }
        $valoresGuardar = [$identificador, $descripcion];
    } elseif ($tipo === 'espacios_comunes') {
        $nombre = textoAdmin('identificador', 100, true);
        $descripcion = textoAdmin('descripcion', 500);
        $capacidadTexto = textoAdmin('capacidad', 10);
        $capacidad = $capacidadTexto === '' ? null : filter_var($capacidadTexto, FILTER_VALIDATE_INT);
        if (!preg_match('/^[\p{L}\p{N}_.\/ -]{1,100}$/uD', $nombre)
            || ($capacidadTexto !== '' && ($capacidad === false || $capacidad < 1 || $capacidad > 100000))) {
            responderAdmin(false, 'Revisa el nombre y la capacidad del espacio común.', 400);
        }
        $valoresGuardar = [$nombre, $descripcion, $capacidad];
    } else {
        $rut = rutResidenteInfraestructuraAdmin(textoAdmin('rut', 20, true));
        $nombre = preg_replace('/\s+/u', ' ', textoAdmin('nombre', 100, true));
        $apellido = preg_replace('/\s+/u', ' ', textoAdmin('apellido', 100, true));
        $telefono = textoAdmin('telefono', 32);
        $correo = textoAdmin('correo', 100);
        $tipoResidente = textoAdmin('tipo_residente', 20, true);
        $idDepartamento = enteroAdmin($_POST['id_departamento'] ?? null);
        if (
            !$rut ||
            !$idDepartamento ||
            !in_array($tipoResidente, ['propietario', 'arrendatario', 'conviviente'], true) ||
            !departamentoEstructuraAdmin($bd, $idDepartamento, $condominio) ||
            !preg_match("/^[\p{L}\p{M}]+(?:[ '\\x{2019}-][\p{L}\p{M}]+)*$/uD", $nombre) ||
            !preg_match("/^[\p{L}\p{M}]+(?:[ '\\x{2019}-][\p{L}\p{M}]+)*$/uD", $apellido) ||
            ($telefono !== '' && !preg_match('/^[+0-9\s().-]{5,32}$/uD', $telefono)) ||
            ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL))
        ) {
            responderAdmin(false, 'Revisa el RUT, nombre, apellido, contacto y departamento del residente.', 400);
        }
        $valoresGuardar = [$idDepartamento, $rut, $nombre, $apellido, $telefono, $correo, $tipoResidente];
    }

    $version = $id ? textoAdmin('version', 64, true) : '';
    $bd->beginTransaction();
    if ($id) {
        $anterior = consultarFilaEstructuraAdmin($bd, $tipo, $id, $condominio, true);
        if (!$anterior) {
            $bd->rollBack();
            responderAdmin(false, 'El registro no pertenece a tu condominio.', 404);
        }
        validarVersionEstructuraAdmin($bd, $anterior, $version);
    }

    if ($tipo === 'estacionamientos') {
        [$identificador, $descripcion, $idDepartamento] = $valoresGuardar;
        if ($id) {
            consultarAdmin(
                $bd,
                'UPDATE estacionamiento SET id_departamento_fk = ?, numero_estacionamiento = ?,
                    descripcion = NULLIF(?, \'\'), actualizado_en = timezone(\'UTC\', now())
                 WHERE id_estacionamiento = ? AND id_condominio_fk = ?',
                [$idDepartamento, $identificador, $descripcion, $id, $condominio]
            );
        } else {
            $id = (int) consultarAdmin(
                $bd,
                'INSERT INTO estacionamiento
                    (id_condominio_fk, id_departamento_fk, numero_estacionamiento, descripcion)
                 VALUES (?, ?, ?, NULLIF(?, \'\')) RETURNING id_estacionamiento',
                [$condominio, $idDepartamento, $identificador, $descripcion]
            )->fetchColumn();
        }
    } elseif ($tipo === 'oficinas') {
        [$identificador, $descripcion] = $valoresGuardar;
        if ($id) {
            consultarAdmin(
                $bd,
                'UPDATE oficina SET identificador = ?, descripcion = NULLIF(?, \'\'),
                    actualizado_en = timezone(\'UTC\', now())
                 WHERE id_oficina = ? AND id_condominio_fk = ?',
                [$identificador, $descripcion, $id, $condominio]
            );
        } else {
            $id = (int) consultarAdmin(
                $bd,
                'INSERT INTO oficina (id_condominio_fk, identificador, descripcion)
                 VALUES (?, ?, NULLIF(?, \'\')) RETURNING id_oficina',
                [$condominio, $identificador, $descripcion]
            )->fetchColumn();
        }
    } elseif ($tipo === 'espacios_comunes') {
        [$nombre, $descripcion, $capacidad] = $valoresGuardar;
        if ($id) {
            consultarAdmin(
                $bd,
                'UPDATE espacio_comun SET nombre = ?, capacidad = ?, descripcion = NULLIF(?, \'\'),
                    actualizado_en = timezone(\'UTC\', now())
                 WHERE id_espacio_comun = ? AND id_condominio_fk = ?',
                [$nombre, $capacidad, $descripcion, $id, $condominio]
            );
        } else {
            $id = (int) consultarAdmin(
                $bd,
                'INSERT INTO espacio_comun (id_condominio_fk, nombre, capacidad, descripcion)
                 VALUES (?, ?, ?, NULLIF(?, \'\')) RETURNING id_espacio_comun',
                [$condominio, $nombre, $capacidad, $descripcion]
            )->fetchColumn();
        }
    } else {
        [$idDepartamento, $rut, $nombre, $apellido, $telefono, $correo, $tipoResidente] = $valoresGuardar;
        try {
            if ($id) {
                consultarAdmin(
                    $bd,
                    'UPDATE residente SET id_departamento_fk = ?, rut_residente = ?,
                        nombre_residente = ?, apellido_residente = ?,
                        telefono_residente = NULLIF(?, \'\'), correo_residente = NULLIF(?, \'\'),
                        tipo_residente = ?, actualizado_en = timezone(\'UTC\', now())
                     WHERE id_residente = ? AND id_condominio_fk = ?',
                    [$idDepartamento, $rut, $nombre, $apellido, $telefono, $correo, $tipoResidente, $id, $condominio]
                );
            } else {
                $id = (int) consultarAdmin(
                    $bd,
                    'INSERT INTO residente
                        (id_condominio_fk, id_departamento_fk, rut_residente,
                         nombre_residente, apellido_residente, telefono_residente,
                         correo_residente, tipo_residente)
                     VALUES (?, ?, ?, ?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), ?)
                     RETURNING id_residente',
                    [$condominio, $idDepartamento, $rut, $nombre, $apellido, $telefono, $correo, $tipoResidente]
                )->fetchColumn();
            }
        } catch (PDOException $error) {
            responderConflictoArrendatarioAdmin($bd, $error);
        }
    }
    $bd->commit();
    responderAdmin(true, 'Registro guardado.', 200, ['id' => $id]);
});
