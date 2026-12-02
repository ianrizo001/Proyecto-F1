<?php

require_once __DIR__ . '/../includes/nucleo.php';
require_once __DIR__ . '/../includes/archivos.php';

$usuario = requerir_login();
exigir_post();
exigir_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    responder_json(['ok' => false, 'mensaje' => 'Publicación no válida.'], 422);
}

try {
    $pdo = conexion();
    $stmt = $pdo->prepare('SELECT id, usuario_id, imagen, pdf FROM publicaciones WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $publicacion = $stmt->fetch();
    if (!$publicacion) {
        responder_json(['ok' => false, 'mensaje' => 'La publicación ya no existe.'], 404);
    }
    if (!puede_modificar($publicacion, $usuario)) {
        responder_json(['ok' => false, 'mensaje' => 'No tienes permiso para eliminar esta publicación.'], 403);
    }
    $stmt = $pdo->prepare('DELETE FROM publicaciones WHERE id = :id');
    $stmt->execute([':id' => $id]);
} catch (PDOException $excepcion) {
    error_log('[F1Apex] ' . $excepcion->getMessage());
    responder_json(['ok' => false, 'mensaje' => 'No se pudo eliminar la publicación. Inténtalo de nuevo más tarde.'], 500);
}

borrar_archivo($publicacion['imagen']);
borrar_archivo($publicacion['pdf']);

responder_json(['ok' => true, 'mensaje' => 'La publicación se eliminó correctamente.']);
