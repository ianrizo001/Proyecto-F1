<?php

require_once __DIR__ . '/includes/nucleo.php';

$id = (int) ($_GET['id'] ?? 0);

$fila = false;
if ($id > 0) {
    $stmt = conexion()->prepare(
        'SELECT p.id, p.titulo, p.categoria, p.resumen, p.contenido, p.imagen, p.pdf, p.pdf_nombre, p.creado_en, p.actualizado_en, u.nombre AS autor
         FROM publicaciones p
         INNER JOIN usuarios u ON u.id = p.usuario_id
         WHERE p.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();
}

if (!$fila) {
    pagina_error('Publicación no encontrada', 'La publicación que buscas no existe o fue eliminada.', 404);
}

$tituloPagina = 'F1 Apex | ' . $fila['titulo'];
$descripcionPagina = $fila['resumen'];
$menuActivo = 'publicaciones';
require __DIR__ . '/includes/header.php';
?>
        <article class="articulo-detalle">
            <a class="btn btn-outline-light mb-4" href="<?= e(url('publicaciones.php')) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver a publicaciones</a>

            <span class="badge bg-danger mb-3"><?= e($fila['categoria']) ?></span>
            <h1><?= e($fila['titulo']) ?></h1>
            <p class="small">
                <i class="fa-regular fa-user" aria-hidden="true"></i> <?= e($fila['autor']) ?>
                &middot; <i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= e(fecha_corta($fila['creado_en'])) ?>
            </p>
            <p class="lead"><?= e($fila['resumen']) ?></p>

            <?php if ($fila['imagen']) { ?>
                <img class="imagen-detalle img-fluid rounded-4 mb-4" src="<?= e(url($fila['imagen'])) ?>" alt="Imagen de <?= e($fila['titulo']) ?>">
            <?php } ?>

            <div class="contenido-enriquecido"><?= $fila['contenido'] ?></div>

            <?php if ($fila['pdf']) { ?>
                <div class="bloque-informacion mt-4">
                    <h3><i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Documento adjunto</h3>
                    <p><?= e($fila['pdf_nombre'] ?: 'documento.pdf') ?></p>
                    <a class="btn btn-danger" href="<?= e(url($fila['pdf'])) ?>" target="_blank" rel="noopener noreferrer" download="<?= e($fila['pdf_nombre'] ?: 'documento.pdf') ?>">
                        <i class="fa-solid fa-download" aria-hidden="true"></i> Descargar PDF
                    </a>
                </div>
            <?php } ?>
        </article>
<?php require __DIR__ . '/includes/footer.php'; ?>
