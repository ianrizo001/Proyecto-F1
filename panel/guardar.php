<?php

require_once __DIR__ . '/../includes/nucleo.php';
require_once __DIR__ . '/../includes/archivos.php';

$usuario = requerir_login();
exigir_post();
exigir_csrf();

$id = (int) ($_POST['id'] ?? 0);
$titulo = limpiar($_POST['titulo'] ?? '');
$categoria = limpiar($_POST['categoria'] ?? '');
$resumen = limpiar($_POST['resumen'] ?? '');
$contenido = sanear_html(is_string($_POST['contenido'] ?? null) ? $_POST['contenido'] : '');
$quitarImagen = !empty($_POST['quitar_imagen']);
$quitarPdf = !empty($_POST['quitar_pdf']);

$largo = function (string $texto): int {
    return mb_strlen($texto, 'UTF-8');
};

$errores = [];
if ($largo($titulo) < 5 || $largo($titulo) > 120) {
    $errores[] = 'El título debe tener entre 5 y 120 caracteres.';
}
if (!in_array($categoria, categorias(), true)) {
    $errores[] = 'Selecciona una categoría válida.';
}
if ($largo($resumen) < 10 || $largo($resumen) > 255) {
    $errores[] = 'El resumen debe tener entre 10 y 255 caracteres.';
}
if ($largo(texto_plano($contenido)) < 30) {
    $errores[] = 'El contenido debe tener al menos 30 caracteres.';
}
if (strlen($contenido) > 200000) {
    $errores[] = 'El contenido es demasiado extenso.';
}

$actual = null;
if ($id > 0) {
    $stmt = conexion()->prepare('SELECT * FROM publicaciones WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $actual = $stmt->fetch() ?: null;
    if (!$actual) {
        responder_json(['ok' => false, 'mensaje' => 'La publicación no existe.'], 404);
    }
    if (!puede_modificar($actual, $usuario)) {
        responder_json(['ok' => false, 'mensaje' => 'No tienes permiso para editar esta publicación.'], 403);
    }
}

$imagen = subir_archivo($_FILES['imagen'] ?? null, 'imagen');
$pdf = subir_archivo($_FILES['pdf'] ?? null, 'pdf');
if (!$imagen['ok']) {
    $errores[] = $imagen['error'];
}
if (!$pdf['ok']) {
    $errores[] = $pdf['error'];
}

if ($errores) {
    borrar_archivo($imagen['ruta']);
    borrar_archivo($pdf['ruta']);
    responder_json(['ok' => false, 'mensaje' => 'Revisa los datos del formulario.', 'errores' => $errores], 422);
}

$rutaImagen = $actual['imagen'] ?? null;
$rutaPdf = $actual['pdf'] ?? null;
$nombrePdf = $actual['pdf_nombre'] ?? null;
$obsoletos = [];

if ($imagen['ruta']) {
    if ($rutaImagen) {
        $obsoletos[] = $rutaImagen;
    }
    $rutaImagen = $imagen['ruta'];
} elseif ($quitarImagen) {
    if ($rutaImagen) {
        $obsoletos[] = $rutaImagen;
    }
    $rutaImagen = null;
}

if ($pdf['ruta']) {
    if ($rutaPdf) {
        $obsoletos[] = $rutaPdf;
    }
    $rutaPdf = $pdf['ruta'];
    $nombrePdf = $pdf['nombre'];
} elseif ($quitarPdf) {
    if ($rutaPdf) {
        $obsoletos[] = $rutaPdf;
    }
    $rutaPdf = null;
    $nombrePdf = null;
}

try {
    $pdo = conexion();
    if ($actual) {
        $stmt = $pdo->prepare(
            'UPDATE publicaciones
             SET titulo = :titulo, categoria = :categoria, resumen = :resumen, contenido = :contenido,
                 imagen = :imagen, pdf = :pdf, pdf_nombre = :pdf_nombre
             WHERE id = :id'
        );
        $stmt->execute([
            ':titulo' => $titulo,
            ':categoria' => $categoria,
            ':resumen' => $resumen,
            ':contenido' => $contenido,
            ':imagen' => $rutaImagen,
            ':pdf' => $rutaPdf,
            ':pdf_nombre' => $nombrePdf,
            ':id' => $id,
        ]);
        $mensaje = 'La publicación se actualizó correctamente.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO publicaciones (usuario_id, titulo, categoria, resumen, contenido, imagen, pdf, pdf_nombre)
             VALUES (:usuario, :titulo, :categoria, :resumen, :contenido, :imagen, :pdf, :pdf_nombre)'
        );
        $stmt->execute([
            ':usuario' => $usuario['id'],
            ':titulo' => $titulo,
            ':categoria' => $categoria,
            ':resumen' => $resumen,
            ':contenido' => $contenido,
            ':imagen' => $rutaImagen,
            ':pdf' => $rutaPdf,
            ':pdf_nombre' => $nombrePdf,
        ]);
        $mensaje = 'La publicación se creó correctamente.';
    }
} catch (PDOException $excepcion) {
    error_log('[F1Apex] ' . $excepcion->getMessage());
    borrar_archivo($imagen['ruta']);
    borrar_archivo($pdf['ruta']);
    responder_json(['ok' => false, 'mensaje' => 'No se pudo guardar la publicación. Inténtalo de nuevo más tarde.'], 500);
}

foreach ($obsoletos as $ruta) {
    borrar_archivo($ruta);
}

flash('success', $mensaje);
responder_json(['ok' => true, 'mensaje' => $mensaje, 'redirigir' => url('panel/index.php')]);
