<?php
// TITULO 1 REUTILIZAR LOS CONTROLES DE ACCESO DEL ADMINISTRADOR
require_once __DIR__ . '/comun_admin.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    ejecutarAdmin('GET', function (PDO $bd, int $condominio): void {
        $filas = consultarAdmin($bd,
            "SELECT s.id_usuario, u.nombre_usuario, u.apellido_usuario, u.rut_usuario, u.rol_usuario,
                s.solicitada_en AT TIME ZONE 'America/Santiago' AS fecha,
                extract(epoch FROM s.solicitada_en)::text AS version_solicitud
             FROM conserje_privado.solicitud_recuperacion s
             JOIN public.usuario u ON u.id_usuario = s.id_usuario AND u.id_condominio_fk = s.id_condominio
             WHERE s.id_condominio = ? AND s.estado = 'pendiente'
                 AND s.solicitada_en > now() - interval '24 hours'
                 AND u.rol_usuario IN ('conserje', 'residente')
             ORDER BY s.solicitada_en, s.id_usuario LIMIT 25",
            [$condominio]
        )->fetchAll();
        responderAdmin(true, '', 200, $filas);
    });
}

// TITULO 2 CONFIRMAR LA DECISION Y EMITIR UN CODIGO DE UN SOLO USO
ejecutarAdmin('POST', function (PDO $bd, int $condominio, int $administrador): void {
    $idUsuario = enteroAdmin($_POST['id_usuario'] ?? null);
    $decidir = $_POST['decision'] ?? '';
    $version = $_POST['version_solicitud'] ?? '';
    if (!$idUsuario || !in_array($decidir, ['aprobar', 'rechazar'], true)
        || !is_string($version) || !preg_match('/^[0-9]{1,14}(?:\.[0-9]{1,6})?$/D', $version)) {
        responderAdmin(false, 'Revisa la solicitud y la decisión.', 400);
    }

    $aprobar = $decidir === 'aprobar';
    if ($aprobar) {
        if (($_POST['identidad'] ?? '') !== 'on') {
            responderAdmin(false, 'Confirma que verificaste la identidad de la persona.', 400);
        }
        $actual = $_POST['contrasena_admin'] ?? '';
        $hash = consultarAdmin($bd,
            "SELECT contraseña FROM public.usuario
             WHERE id_usuario = ? AND id_condominio_fk = ? AND rol_usuario = 'admin'",
            [$administrador, $condominio]
        )->fetchColumn();
        if (!is_string($actual) || $actual === '' || strlen($actual) > 72 || str_contains($actual, "\0")
            || !is_string($hash) || !password_verify($actual, $hash)) {
            responderAdmin(false, 'Confirma tu contraseña de administrador para emitir el código.', 403);
        }
    }

    $codigo = $aprobar ? strtoupper(bin2hex(random_bytes(16))) : null;
    $cambio = consultarAdmin($bd,
        "UPDATE conserje_privado.solicitud_recuperacion s
         SET estado = ?, resuelta_en = now(), id_admin = ?, huella = ?,
             vence_en = CASE WHEN CAST(? AS integer) = 1 THEN now() + interval '30 minutes' END
         FROM public.usuario u
         WHERE s.id_usuario = ? AND s.id_condominio = ? AND s.estado = 'pendiente'
             AND s.solicitada_en > now() - interval '24 hours'
             AND extract(epoch FROM s.solicitada_en) = CAST(? AS numeric)
             AND u.id_usuario = s.id_usuario AND u.id_condominio_fk = s.id_condominio
             AND u.rol_usuario IN ('conserje', 'residente')",
        [$aprobar ? 'aprobada' : 'rechazada', $administrador, $codigo === null ? null : hash('sha256', $codigo),
            $aprobar ? 1 : 0, $idUsuario, $condominio, $version]
    );
    if ($cambio->rowCount() !== 1) {
        responderAdmin(false, 'La solicitud ya se resolvió, venció o pertenece a otro condominio.', 409);
    }
    if ($codigo !== null) {
        responderAdmin(true, 'Entrega el código en privado a la persona cuya identidad verificaste.', 200,
            ['codigo' => implode('-', str_split($codigo, 4))]);
    }
    responderAdmin(true, 'Solicitud rechazada.');
});
