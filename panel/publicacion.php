<?php

require_once __DIR__ . '/../includes/nucleo.php';

$usuario = requerir_login();

$id = (int) ($_GET['id'] ?? 0);
$publicacion = null;

if ($id > 0) {
    $stmt = conexion()->prepare('SELECT * FROM publicaciones WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $publicacion = $stmt->fetch() ?: null;
    if (!$publicacion) {
        flash('error', 'La publicación que intentas editar no existe.');
        redirigir('panel/index.php');
    }
    if (!puede_modificar($publicacion, $usuario)) {
        flash('error', 'No tienes permiso para editar esa publicación.');
        redirigir('panel/index.php');
    }
}

$editando = $publicacion !== null;
$valor = function (string $campo) use ($publicacion): string {
    return $publicacion ? (string) $publicacion[$campo] : '';
};
$maxImagenMb = round((int) config('max_imagen') / 1048576);
$maxPdfMb = round((int) config('max_pdf') / 1048576);

$tituloPagina = 'F1 Apex | ' . ($editando ? 'Editar publicación' : 'Nueva publicación');
$menuActivo = 'panel';
$cargarEditor = true;
require __DIR__ . '/../includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta"><?= $editando ? 'EDITAR CONTENIDO' : 'NUEVO CONTENIDO' ?></span>
            <h1><?= $editando ? 'EDITAR' : 'NUEVA' ?> <span>PUBLICACIÓN</span></h1>
            <p>Escribe con formato, adjunta una imagen y, si lo deseas, un documento PDF.</p>
        </section>

        <div class="formulario-contenedor">
            <form id="form-publicacion" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= $editando ? (int) $publicacion['id'] : 0 ?>">

                <div class="row g-3">
                    <div class="col-lg-8">
                        <label for="titulo" class="form-label">Título</label>
                        <input class="form-control" type="text" id="titulo" name="titulo" value="<?= e($valor('titulo')) ?>" minlength="5" maxlength="120" placeholder="Título de la publicación" required>
                        <div class="invalid-feedback">El título debe tener entre 5 y 120 caracteres.</div>
                    </div>

                    <div class="col-lg-4">
                        <label for="categoria" class="form-label">Categoría</label>
                        <select class="form-select" id="categoria" name="categoria" required>
                            <option value="">Selecciona una categoría</option>
                            <?php foreach (categorias() as $opcion) { ?>
                                <option value="<?= e($opcion) ?>"<?= $valor('categoria') === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                            <?php } ?>
                        </select>
                        <div class="invalid-feedback">Selecciona una categoría.</div>
                    </div>

                    <div class="col-12">
                        <label for="resumen" class="form-label">Resumen</label>
                        <textarea class="form-control" id="resumen" name="resumen" rows="2" minlength="10" maxlength="255" placeholder="Describe brevemente la publicación (10 a 255 caracteres)" required><?= e($valor('resumen')) ?></textarea>
                        <div class="invalid-feedback">El resumen debe tener entre 10 y 255 caracteres.</div>
                    </div>

                    <div class="col-12">
                        <label for="contenido" class="form-label">Contenido</label>
                        <textarea class="form-control" id="contenido" name="contenido" rows="10"><?= e($valor('contenido')) ?></textarea>
                    </div>

                    <div class="col-lg-6">
                        <label for="imagen" class="form-label">Imagen (JPG, PNG o WEBP · máx. <?= $maxImagenMb ?> MB)</label>
                        <input class="form-control" type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max="<?= (int) config('max_imagen') ?>">
                        <img id="vista-previa" class="vista-previa mt-3<?= $editando && $publicacion['imagen'] ? '' : ' d-none' ?>" src="<?= $editando && $publicacion['imagen'] ? e(url($publicacion['imagen'])) : '' ?>" alt="Vista previa de la imagen">
                        <?php if ($editando && $publicacion['imagen']) { ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="form-check-label" for="quitar_imagen">Quitar la imagen actual</label>
                            </div>
                        <?php } ?>
                    </div>

                    <div class="col-lg-6">
                        <label for="pdf" class="form-label">Documento PDF (máx. <?= $maxPdfMb ?> MB)</label>
                        <input class="form-control" type="file" id="pdf" name="pdf" accept=".pdf,application/pdf" data-max="<?= (int) config('max_pdf') ?>">
                        <?php if ($editando && $publicacion['pdf']) { ?>
                            <p class="small mt-3 mb-1"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i>
                                <a href="<?= e(url($publicacion['pdf'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($publicacion['pdf_nombre'] ?: 'documento.pdf') ?></a>
                            </p>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="quitar_pdf" name="quitar_pdf" value="1">
                                <label class="form-check-label" for="quitar_pdf">Quitar el PDF actual</label>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-danger" type="submit" id="boton-guardar">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <?= $editando ? 'Guardar cambios' : 'Publicar' ?>
                    </button>
                    <a class="btn btn-outline-light" href="<?= e(url('panel/index.php')) ?>">Cancelar</a>
                </div>
            </form>
        </div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
