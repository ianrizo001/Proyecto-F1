<?php

function consultar_publicaciones(string $q, string $categoria, ?int $usuarioId, int $pagina): array
{
    $porPagina = max(1, (int) config('por_pagina'));
    $condiciones = [];
    $parametros = [];
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $condiciones[] = '(p.titulo LIKE :q1 OR p.resumen LIKE :q2)';
        $parametros[':q1'] = $like;
        $parametros[':q2'] = $like;
    }
    if ($categoria !== '' && in_array($categoria, categorias(), true)) {
        $condiciones[] = 'p.categoria = :categoria';
        $parametros[':categoria'] = $categoria;
    }
    if ($usuarioId !== null) {
        $condiciones[] = 'p.usuario_id = :usuario';
        $parametros[':usuario'] = $usuarioId;
    }
    $donde = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
    $pdo = conexion();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM publicaciones p $donde");
    $stmt->execute($parametros);
    $total = (int) $stmt->fetchColumn();
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(max(1, $pagina), $paginas);
    $desplazamiento = ($pagina - 1) * $porPagina;
    $stmt = $pdo->prepare(
        "SELECT p.id, p.usuario_id, p.titulo, p.categoria, p.resumen, p.imagen, p.pdf, p.creado_en, u.nombre AS autor
         FROM publicaciones p
         INNER JOIN usuarios u ON u.id = p.usuario_id
         $donde
         ORDER BY p.creado_en DESC, p.id DESC
         LIMIT :limite OFFSET :desplazamiento"
    );
    foreach ($parametros as $clave => $valor) {
        $stmt->bindValue($clave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':desplazamiento', $desplazamiento, PDO::PARAM_INT);
    $stmt->execute();
    return ['filas' => $stmt->fetchAll(), 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas];
}

function html_paginacion(int $pagina, int $paginas): string
{
    if ($paginas <= 1) {
        return '';
    }
    $boton = function (string $texto, int $destino, bool $activo = false, bool $deshabilitado = false, string $etiqueta = ''): string {
        $clases = 'page-item' . ($activo ? ' active' : '') . ($deshabilitado ? ' disabled' : '');
        $aria = $etiqueta !== '' ? ' aria-label="' . e($etiqueta) . '"' : '';
        $estado = $deshabilitado ? ' disabled' : '';
        $actual = $activo ? ' aria-current="page"' : '';
        return '<li class="' . $clases . '"><button type="button" class="page-link" data-pagina="' . $destino . '"' . $aria . $actual . $estado . '>' . $texto . '</button></li>';
    };
    $html = '<nav aria-label="Paginación"><ul class="pagination justify-content-center flex-wrap mt-4">';
    $html .= $boton('&laquo;', $pagina - 1, false, $pagina <= 1, 'Anterior');
    $inicio = max(1, $pagina - 2);
    $fin = min($paginas, $pagina + 2);
    for ($i = $inicio; $i <= $fin; $i++) {
        $html .= $boton((string) $i, $i, $i === $pagina);
    }
    $html .= $boton('&raquo;', $pagina + 1, false, $pagina >= $paginas, 'Siguiente');
    return $html . '</ul></nav>';
}

function html_lista_panel(array $usuario, string $q, string $categoria, int $pagina): string
{
    $esAdmin = $usuario['rol'] === 'admin';
    $resultado = consultar_publicaciones($q, $categoria, $esAdmin ? null : (int) $usuario['id'], $pagina);
    ob_start();
    if (!$resultado['filas']) { ?>
        <div class="vacio text-center py-5">
            <i class="fa-regular fa-folder-open fa-2x mb-3" aria-hidden="true"></i>
            <p class="mb-0">No se encontraron publicaciones.</p>
        </div>
    <?php } else { ?>
        <p class="small mb-2"><?= (int) $resultado['total'] ?> publicación(es) encontradas</p>
        <div class="table-responsive">
            <table class="table align-middle tabla-datos">
                <thead>
                    <tr>
                        <th scope="col">Imagen</th>
                        <th scope="col">Título</th>
                        <th scope="col">Categoría</th>
                        <?php if ($esAdmin) { ?><th scope="col">Autor</th><?php } ?>
                        <th scope="col">Archivos</th>
                        <th scope="col">Fecha</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($resultado['filas'] as $fila) { ?>
                    <tr>
                        <td>
                            <img class="miniatura" src="<?= e(url($fila['imagen'] ?: 'IMG/f1-2.webp')) ?>" alt="Imagen de <?= e($fila['titulo']) ?>" loading="lazy">
                        </td>
                        <td class="celda-titulo"><?= e($fila['titulo']) ?></td>
                        <td><span class="badge bg-danger"><?= e($fila['categoria']) ?></span></td>
                        <?php if ($esAdmin) { ?><td><?= e($fila['autor']) ?></td><?php } ?>
                        <td>
                            <?php if ($fila['imagen']) { ?><i class="fa-regular fa-image me-2" title="Con imagen" aria-label="Con imagen"></i><?php } ?>
                            <?php if ($fila['pdf']) { ?><i class="fa-regular fa-file-pdf" title="Con PDF" aria-label="Con PDF"></i><?php } ?>
                        </td>
                        <td><?= e(fecha_corta($fila['creado_en'])) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-light" href="<?= e(url('publicacion.php?id=' . (int) $fila['id'])) ?>" title="Ver" aria-label="Ver publicación"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
                            <a class="btn btn-sm btn-outline-light" href="<?= e(url('panel/publicacion.php?id=' . (int) $fila['id'])) ?>" title="Editar" aria-label="Editar publicación"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar" data-id="<?= (int) $fila['id'] ?>" data-titulo="<?= e($fila['titulo']) ?>" title="Eliminar" aria-label="Eliminar publicación"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?= html_paginacion($resultado['pagina'], $resultado['paginas']) ?>
    <?php }
    return (string) ob_get_clean();
}

function html_lista_publica(string $q, string $categoria, int $pagina): string
{
    $resultado = consultar_publicaciones($q, $categoria, null, $pagina);
    ob_start();
    if (!$resultado['filas']) { ?>
        <div class="vacio text-center py-5">
            <i class="fa-regular fa-newspaper fa-2x mb-3" aria-hidden="true"></i>
            <p class="mb-0">Todavía no hay publicaciones que coincidan con tu búsqueda.</p>
        </div>
    <?php } else { ?>
        <div class="row g-4 align-items-stretch">
            <?php foreach ($resultado['filas'] as $fila) { ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100">
                        <img src="<?= e(url($fila['imagen'] ?: 'IMG/f1-2.webp')) ?>" class="card-img-top" alt="Imagen de <?= e($fila['titulo']) ?>" loading="lazy">
                        <div class="card-body">
                            <h3 class="card-title"><?= e($fila['titulo']) ?></h3>
                            <p class="card-text"><?= e($fila['resumen']) ?></p>
                            <p class="small mb-3">
                                <i class="fa-regular fa-user" aria-hidden="true"></i> <?= e($fila['autor']) ?>
                                &middot; <?= e(fecha_corta($fila['creado_en'])) ?>
                            </p>
                            <span class="badge bg-danger mb-3 align-self-start"><?= e($fila['categoria']) ?></span>
                            <a href="<?= e(url('publicacion.php?id=' . (int) $fila['id'])) ?>" class="btn btn-outline-danger mt-auto align-self-start">Leer publicación</a>
                        </div>
                    </article>
                </div>
            <?php } ?>
        </div>
        <?= html_paginacion($resultado['pagina'], $resultado['paginas']) ?>
    <?php }
    return (string) ob_get_clean();
}
