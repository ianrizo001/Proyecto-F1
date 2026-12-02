<?php

require_once __DIR__ . '/../includes/nucleo.php';
require_once __DIR__ . '/../includes/listas.php';

$usuario = requerir_login();
$esAdmin = $usuario['rol'] === 'admin';

$pdo = conexion();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM publicaciones WHERE usuario_id = :id');
$stmt->execute([':id' => $usuario['id']]);
$misPublicaciones = (int) $stmt->fetchColumn();

$totalPublicaciones = $misPublicaciones;
$totalUsuarios = 0;
if ($esAdmin) {
    $totalPublicaciones = (int) $pdo->query('SELECT COUNT(*) FROM publicaciones')->fetchColumn();
    $totalUsuarios = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
}

$q = limpiar($_GET['q'] ?? '');
$categoria = limpiar($_GET['categoria'] ?? '');
$listaHtml = html_lista_panel($usuario, $q, $categoria, (int) ($_GET['pagina'] ?? 1));

$tituloPagina = 'F1 Apex | Panel';
$menuActivo = 'panel';
require __DIR__ . '/../includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta"><?= $esAdmin ? 'ADMINISTRADOR' : 'MI ESPACIO' ?></span>
            <h1>PANEL DE <span>CONTROL</span></h1>
            <p>Hola, <?= e($usuario['nombre']) ?>. <?= $esAdmin ? 'Puedes gestionar todas las publicaciones y los usuarios.' : 'Aquí puedes gestionar tus publicaciones.' ?></p>
        </section>

        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-lg-<?= $esAdmin ? '4' : '6' ?>">
                <div class="tarjeta-estadistica h-100">
                    <i class="fa-solid fa-newspaper" aria-hidden="true"></i>
                    <span class="cifra"><?= $totalPublicaciones ?></span>
                    <span class="texto"><?= $esAdmin ? 'Publicaciones totales' : 'Mis publicaciones' ?></span>
                </div>
            </div>
            <?php if ($esAdmin) { ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="tarjeta-estadistica h-100">
                        <i class="fa-solid fa-pen-nib" aria-hidden="true"></i>
                        <span class="cifra"><?= $misPublicaciones ?></span>
                        <span class="texto">Publicadas por mí</span>
                    </div>
                </div>
                <div class="col-sm-12 col-lg-4">
                    <div class="tarjeta-estadistica h-100">
                        <i class="fa-solid fa-users" aria-hidden="true"></i>
                        <span class="cifra"><?= $totalUsuarios ?></span>
                        <span class="texto">Usuarios registrados</span>
                    </div>
                </div>
            <?php } else { ?>
                <div class="col-sm-6 col-lg-6">
                    <div class="tarjeta-estadistica h-100">
                        <i class="fa-solid fa-id-badge" aria-hidden="true"></i>
                        <span class="cifra texto-rol">Usuario</span>
                        <span class="texto">Tu rol en el sitio</span>
                    </div>
                </div>
            <?php } ?>
        </div>

        <section class="seccion">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
                <div class="seccion-titulo mb-0">
                    <span class="subtitulo">GESTIÓN DE CONTENIDO</span>
                    <h2 class="mb-0"><?= $esAdmin ? 'TODAS LAS' : 'MIS' ?> <span>PUBLICACIONES</span></h2>
                </div>
                <a class="btn btn-danger" href="<?= e(url('panel/publicacion.php')) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nueva publicación</a>
            </div>

            <form class="row g-3 mb-4 filtros" data-filtros data-destino="#lista-panel" role="search" autocomplete="off">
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

            <div id="lista-panel" data-lista data-endpoint="<?= e(url('panel/listar.php')) ?>" aria-live="polite">
                <?= $listaHtml ?>
            </div>
        </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
