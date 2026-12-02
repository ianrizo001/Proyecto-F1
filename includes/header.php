<?php
$usuarioNav = $_SESSION['usuario'] ?? null;
$menuActivo = $menuActivo ?? '';
$tituloPagina = $tituloPagina ?? 'F1 Apex';
$descripcionPagina = $descripcionPagina ?? 'Publicaciones, panel de gestión y comunidad de F1 Apex.';
$activa = function (string $clave) use ($menuActivo): string {
    return $menuActivo === $clave ? ' active' : '';
};
$actual = function (string $clave) use ($menuActivo): string {
    return $menuActivo === $clave ? ' aria-current="page"' : '';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($descripcionPagina) ?>">
    <meta name="theme-color" content="#111318">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(url()) ?>">
    <title><?= e($tituloPagina) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800;900&family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>">
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark">
            <div class="container">
                <a class="navbar-brand" href="<?= e(url('index.html')) ?>">F1 <span>APEX</span></a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('index.html')) ?>">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('Historia.html')) ?>">Historia</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('Equipos.html')) ?>">Equipos</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('Circuitos.html')) ?>">Circuitos</a></li>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('Contacto.html')) ?>">Contacto</a></li>
                        <li class="nav-item"><a class="nav-link<?= $activa('publicaciones') ?>"<?= $actual('publicaciones') ?> href="<?= e(url('publicaciones.php')) ?>">Publicaciones</a></li>
                        <?php if ($usuarioNav) { ?>
                            <li class="nav-item"><a class="nav-link<?= $activa('panel') ?>"<?= $actual('panel') ?> href="<?= e(url('panel/index.php')) ?>">Panel</a></li>
                            <?php if ($usuarioNav['rol'] === 'admin') { ?>
                                <li class="nav-item"><a class="nav-link<?= $activa('usuarios') ?>"<?= $actual('usuarios') ?> href="<?= e(url('panel/usuarios.php')) ?>">Usuarios</a></li>
                            <?php } ?>
                            <li class="nav-item"><a class="nav-link" href="<?= e(url('logout.php')) ?>">Salir (<?= e(explode(' ', $usuarioNav['nombre'])[0]) ?>)</a></li>
                        <?php } else { ?>
                            <li class="nav-item"><a class="nav-link<?= $activa('login') ?>"<?= $actual('login') ?> href="<?= e(url('login.php')) ?>">Ingresar</a></li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="container">
