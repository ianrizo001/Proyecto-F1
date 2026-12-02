<?php

require_once __DIR__ . '/../includes/nucleo.php';
require_once __DIR__ . '/../includes/archivos.php';

$admin = requerir_rol(['admin']);
exigir_post();
exigir_csrf();

$id = (int) ($_POST['id'] ?? 0);
$accion = limpiar($_POST['accion'] ?? '');

if ($id <= 0) {
    responder_json(['ok' => false, 'mensaje' => 'Usuario no válido.'], 422);
}
if ($id === (int) $admin['id']) {
    responder_json(['ok' => false, 'mensaje' => 'No puedes modificar tu propia cuenta desde esta pantalla.'], 422);
}

try {
    $pdo = conexion();
    $stmt = $pdo->prepare('SELECT id, nombre, activo FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $objetivo = $stmt->fetch();
    if (!$objetivo) {
        responder_json(['ok' => false, 'mensaje' => 'El usuario ya no existe.'], 404);
    }

    if ($accion === 'rol') {
        $rol = limpiar($_POST['rol'] ?? '');
        if (!in_array($rol, ['admin', 'usuario'], true)) {
            responder_json(['ok' => false, 'mensaje' => 'Rol no válido.'], 422);
        }
        $stmt = $pdo->prepare('UPDATE usuarios SET rol = :rol WHERE id = :id');
        $stmt->execute([':rol' => $rol, ':id' => $id]);
        responder_json(['ok' => true, 'mensaje' => 'El rol se actualizó correctamente.']);
    }

    if ($accion === 'estado') {
        $nuevo = (int) $objetivo['activo'] === 1 ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE usuarios SET activo = :activo, intentos = 0, bloqueado_hasta = NULL WHERE id = :id');
        $stmt->execute([':activo' => $nuevo, ':id' => $id]);
        responder_json(['ok' => true, 'mensaje' => $nuevo === 1 ? 'La cuenta fue activada.' : 'La cuenta fue desactivada.']);
    }

    if ($accion === 'eliminar') {
        $stmt = $pdo->prepare('SELECT imagen, pdf FROM publicaciones WHERE usuario_id = :id');
        $stmt->execute([':id' => $id]);
        $archivos = $stmt->fetchAll();
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
        foreach ($archivos as $archivo) {
            borrar_archivo($archivo['imagen']);
            borrar_archivo($archivo['pdf']);
        }
        responder_json(['ok' => true, 'mensaje' => 'El usuario y sus publicaciones se eliminaron correctamente.']);
    }
} catch (PDOException $excepcion) {
    error_log('[F1Apex] ' . $excepcion->getMessage());
    responder_json(['ok' => false, 'mensaje' => 'No se pudo completar la operación. Inténtalo de nuevo más tarde.'], 500);
}

responder_json(['ok' => false, 'mensaje' => 'Acción no válida.'], 422);
