<?php

require_once __DIR__ . '/includes/nucleo.php';
require_once __DIR__ . '/includes/listas.php';

$q = limpiar($_GET['q'] ?? '');
$categoria = limpiar($_GET['categoria'] ?? '');
$pagina = (int) ($_GET['pagina'] ?? 1);

$listaHtml = html_lista_publica($q, $categoria, $pagina);

$tituloPagina = 'F1 Apex | Publicaciones';
$descripcionPagina = 'Lee las publicaciones de la comunidad F1 Apex sobre escuderías, circuitos, pilotos e historia.';
$menuActivo = 'publicaciones';
require __DIR__ . '/includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta">LA COMUNIDAD OPINA</span>
            <h1>PUBLICACIONES <span>F1 APEX</span></h1>
            <p>Artículos, análisis y documentos creados por los aficionados de la Fórmula 1.</p>
        </section>

        <section class="seccion">
            <form class="row g-3 mb-4 filtros" data-filtros data-destino="#lista-publica" role="search" autocomplete="off">
                <div class="col-md-8">
                    <label for="q" class="form-label">Buscar</label>
                    <input class="form-control" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Título o resumen..." maxlength="80">
                </div>
                <div class="col-md-4">
                    <label for="categoria" class="form-label">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="">Todas</option>
                        <?php foreach (categorias() as $opcion) { ?>
                            <option value="<?= e($opcion) ?>"<?= $categoria === $opcion ? ' selected' : '' ?>><?= e($opcion) ?></option>
                        <?php } ?>
                    </select>
                </div>
            </form>

            <div id="lista-publica" data-lista data-endpoint="<?= e(url('api/publicaciones.php')) ?>" aria-live="polite">
                <?= $listaHtml ?>
            </div>
        </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
