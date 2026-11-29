<?php
// TITULO 1 CARGAR LA CONEXION DE LA APLICACION
require_once dirname(__DIR__, 4) . '/base_datos/conexion_postgresql.php';
require_once __DIR__ . '/acceso_usuario.php';

// TITULO 2 GENERAR CINCO CODIGOS TRAS CONFIRMAR LA CONTRASEÑA
// La transacción y el bloqueo del usuario también coordinan los cambios de contraseña.
function generarCodigosRespaldo(PDO $bd, int $idUsuario, string $actual): array
{
    $consulta = $bd->prepare('SELECT contraseña FROM public.usuario WHERE id_usuario = ? FOR UPDATE');
    $consulta->execute([$idUsuario]);
    $hash = $consulta->fetchColumn();
    if (!$hash || !password_verify($actual, $hash)) {
        throw new DomainException('Revisa tu contraseña actual.');
    }

    $bd->prepare('DELETE FROM conserje_privado.codigo_respaldo WHERE id_usuario = ?')->execute([$idUsuario]);
    $insertar = $bd->prepare('INSERT INTO conserje_privado.codigo_respaldo (id_usuario, huella) VALUES (?, ?)');
    $codigos = [];
    for ($i = 0; $i < 5; $i++) {
        $codigo = strtoupper(bin2hex(random_bytes(16)));
        $insertar->execute([$idUsuario, hash('sha256', $codigo)]);
        $codigos[] = implode('-', str_split($codigo, 4));
    }
    return $codigos;
}

// TITULO 3 CONSUMIR UN CODIGO Y GUARDAR LA NUEVA CONTRASEÑA
function recuperarConCodigo(PDO $bd, string $correo, string $codigo, string $nueva): void
{
    $rechazo = 'Revisa tu usuario de acceso y el código de respaldo. Cada código se puede usar una vez.';
    $codigo = strtoupper(str_replace(['-', ' '], '', trim($codigo)));
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || !preg_match('/^[A-F0-9]{32}$/D', $codigo)) {
        throw new DomainException($rechazo);
    }
    $huella = hash('sha256', $codigo);
    $buscar = $bd->prepare('SELECT u.id_usuario FROM public.usuario u
        JOIN conserje_privado.codigo_respaldo c ON c.id_usuario = u.id_usuario
        WHERE u.correo = ? AND c.huella = ? FOR UPDATE OF u');
    $buscar->execute([$correo, $huella]);
    $id = $buscar->fetchColumn();
    if (!$id) throw new DomainException($rechazo);

    $consumir = $bd->prepare('DELETE FROM conserje_privado.codigo_respaldo WHERE id_usuario = ? AND huella = ?');
    $consumir->execute([$id, $huella]);
    if ($consumir->rowCount() !== 1) throw new DomainException($rechazo);
    $actualizar = $bd->prepare('UPDATE public.usuario SET contraseña = ? WHERE id_usuario = ?');
    $actualizar->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
}

// TITULO SOLICITAR AYUDA SIN REVELAR SI LA CUENTA EXISTE
function solicitarRecuperacionAdmin(PDO $bd, string $rut): void
{
    $rut = strtoupper((string) preg_replace('/[.\s-]/u', '', trim($rut)));
    if (!preg_match('/^[0-9]{1,8}[0-9K]$/D', $rut) || (int) substr($rut, 0, -1) === 0) {
        throw new DomainException('Escribe el RUT con su dígito verificador.');
    }

    $consulta = $bd->prepare(
        "WITH cuentas AS (
            SELECT u.id_usuario, u.id_condominio_fk
            FROM public.usuario u
            WHERE ltrim(regexp_replace(upper(u.rut_usuario), '[^0-9K]', '', 'g'), '0') = ?
            LIMIT 2
         )
         INSERT INTO conserje_privado.solicitud_recuperacion AS s (id_usuario, id_condominio, estado)
         SELECT c.id_usuario, c.id_condominio_fk, 'pendiente'
         FROM cuentas c JOIN public.usuario u ON u.id_usuario = c.id_usuario
         WHERE (SELECT count(*) FROM cuentas) = 1
             AND u.rol_usuario IN ('conserje', 'residente')
             AND EXISTS (SELECT 1 FROM public.usuario a WHERE a.rol_usuario = 'admin'
                 AND a.id_condominio_fk = c.id_condominio_fk)
         ON CONFLICT (id_usuario) DO UPDATE SET
             id_condominio = EXCLUDED.id_condominio, estado = 'pendiente', solicitada_en = now(),
             resuelta_en = NULL, id_admin = NULL, huella = NULL, vence_en = NULL
         WHERE s.id_condominio <> EXCLUDED.id_condominio
             OR (s.estado = 'pendiente' AND s.solicitada_en <= now() - interval '24 hours')
             OR (s.estado = 'aprobada' AND s.vence_en <= now())
             OR (s.estado IN ('rechazada', 'usada') AND s.resuelta_en <= now() - interval '15 minutes')"
    );
    $consulta->execute([ltrim($rut, '0')]);
}

// TITULO CAMBIAR LA CONTRASEÑA CON EL CODIGO ENTREGADO POR ADMINISTRACION
function recuperarConCodigoAdmin(PDO $bd, string $codigo, string $nueva): void
{
    $rechazo = 'Revisa el código de Administración. Vence a los 30 minutos y se usa una sola vez.';
    $codigo = strtoupper(str_replace(['-', ' '], '', trim($codigo)));
    if (!preg_match('/^[A-F0-9]{32}$/D', $codigo)) {
        throw new DomainException($rechazo);
    }
    $huella = hash('sha256', $codigo);
    $buscar = $bd->prepare(
        "SELECT u.id_usuario FROM public.usuario u
         JOIN conserje_privado.solicitud_recuperacion s ON s.id_usuario = u.id_usuario
         WHERE s.huella = ? AND s.estado = 'aprobada' AND s.vence_en > clock_timestamp()
             AND u.id_condominio_fk = s.id_condominio AND u.rol_usuario IN ('conserje', 'residente')
         FOR UPDATE OF u"
    );
    $buscar->execute([$huella]);
    $id = $buscar->fetchColumn();
    if ($id === false) {
        throw new DomainException($rechazo);
    }
    $consumir = $bd->prepare(
        "UPDATE conserje_privado.solicitud_recuperacion
         SET estado = 'usada', huella = NULL, vence_en = NULL, resuelta_en = now()
         WHERE id_usuario = ? AND huella = ? AND estado = 'aprobada' AND vence_en > clock_timestamp()"
    );
    $consumir->execute([$id, $huella]);
    if ($consumir->rowCount() !== 1) {
        throw new DomainException($rechazo);
    }
    $bd->prepare('UPDATE public.usuario SET contraseña = ? WHERE id_usuario = ?')
        ->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
}

// TITULO 4 VALIDAR EL FORMULARIO Y EJECUTAR UNA SOLA OPERACION
function procesarRecuperacion(string $modo, int $idUsuario): array
{
    $campo = static fn(string $nombre): string =>
        isset($_POST[$nombre]) && is_string($_POST[$nombre]) ? $_POST[$nombre] : '';
    if (empty($_SESSION['csrf_recuperacion']) || !hash_equals($_SESSION['csrf_recuperacion'], $campo('csrf'))) {
        throw new DomainException('Vuelve a abrir el formulario para continuar.');
    }
    $actual = $campo('actual');
    $nueva = $campo('nueva');
    if ($modo === 'codigos') {
        if (!$idUsuario || $actual === '' || strlen($actual) > 72 || str_contains($actual, "\0")) {
            throw new DomainException('Inicia sesión y confirma tu contraseña actual.');
        }
    } elseif ($modo !== 'solicitar') {
        if (strlen($nueva) > 72 || !preg_match('/^.{8,}$/usD', $nueva) || str_contains($nueva, "\0")
            || !preg_match('/\p{Lu}/u', $nueva) || !preg_match('/\p{Ll}/u', $nueva) || !preg_match('/[0-9]/', $nueva)) {
            throw new DomainException('Usa al menos 8 caracteres, una mayúscula, una minúscula y un número (máximo 72 bytes).');
        }
        if ($nueva !== $campo('confirmar')) throw new DomainException('Las contraseñas deben coincidir.');
    }

    $bd = conectarBasePostgreSQL();
    $bd->beginTransaction();
    try {
        $codigos = [];
        if ($modo === 'codigos') {
            $codigos = generarCodigosRespaldo($bd, $idUsuario, $actual);
        } elseif ($modo === 'solicitar') {
            solicitarRecuperacionAdmin($bd, $campo('rut'));
        } elseif ($modo === 'restablecer') {
            recuperarConCodigoAdmin($bd, $campo('codigo'), $nueva);
        } else {
            recuperarConCodigo($bd, trim($campo('correo')), $campo('codigo'), $nueva);
        }
        $bd->commit();
        $_SESSION['csrf_recuperacion'] = bin2hex(random_bytes(32));
        return $codigos;
    } catch (Throwable $error) {
        if ($bd->inTransaction()) $bd->rollBack();
        throw $error;
    }
}

// TITULO 5 PREPARAR LOS DATOS Y PROCESAR LA SOLICITUD DE RECUPERACION
function prepararVistaRecuperacion(): array
{
    iniciarSesionAcceso();
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    $_SESSION['csrf_recuperacion'] ??= bin2hex(random_bytes(32));
    $idUsuario = ($_SESSION['estado'] ?? '') === 'sesion_iniciada' ? (int) ($_SESSION['id_usuario'] ?? 0) : 0;
    $modo = $_GET['modo'] ?? 'solicitar';
    if (!in_array($modo, ['solicitar', 'restablecer', 'respaldo', 'codigos'], true)) {
        $modo = 'solicitar';
    }
    $generar = $modo === 'codigos';
    $vista = [
        'idUsuario' => $idUsuario,
        'generar' => $generar,
        'modo' => $modo,
        'solicitada' => false,
        'titulo' => $generar ? 'Códigos de respaldo' : 'Recuperar contraseña',
        'codigos' => [],
        'error' => '',
        'guardada' => false,
        'csrf' => $_SESSION['csrf_recuperacion'],
        'urlPanel' => rutaPanelUsuario()
    ];

    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($metodo, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        $vista['error'] = 'Método no permitido.';
        return $vista;
    }
    if ($metodo === 'POST') {
        try {
            $vista['codigos'] = procesarRecuperacion($modo, $idUsuario);
            $vista['solicitada'] = $modo === 'solicitar';
            $vista['guardada'] = in_array($modo, ['restablecer', 'respaldo'], true);
            $vista['csrf'] = $_SESSION['csrf_recuperacion'];
        } catch (DomainException $fallo) {
            $vista['error'] = $fallo->getMessage();
            http_response_code(400);
        } catch (Throwable $fallo) {
            error_log('No se pudo completar la recuperación de contraseña.');
            $vista['error'] = 'No pudimos guardar el cambio. Vuelve a intentarlo.';
            http_response_code(503);
        }
    }
    return $vista;
}
