<?php

require_once __DIR__ . '/../includes/nucleo.php';

$admin = requerir_rol(['admin']);

$stmt = conexion()->query(
    'SELECT u.id, u.nombre, u.correo, u.rol, u.activo, u.creado_en, COUNT(p.id) AS publicaciones
     FROM usuarios u
     LEFT JOIN publicaciones p ON p.usuario_id = u.id
     GROUP BY u.id, u.nombre, u.correo, u.rol, u.activo, u.creado_en
     ORDER BY u.creado_en DESC, u.id DESC
     LIMIT 300'
);
$usuarios = $stmt->fetchAll();

$tituloPagina = 'F1 Apex | Usuarios';
$menuActivo = 'usuarios';
require __DIR__ . '/../includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta">SOLO ADMINISTRADORES</span>
            <h1>GESTIÓN DE <span>USUARIOS</span></h1>
            <p>Cambia roles, activa o desactiva cuentas y elimina usuarios que ya no participen.</p>
        </section>

        <section class="seccion">
            <div class="table-responsive">
                <table class="table align-middle tabla-datos" id="tabla-usuarios">
                    <thead>
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Correo</th>
                            <th scope="col">Rol</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-center">Publicaciones</th>
                            <th scope="col">Registro</th>
                            <th scope="col" class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($usuarios as $fila) {
                        $esYo = (int) $fila['id'] === (int) $admin['id']; ?>
                        <tr>
                            <td><?= e($fila['nombre']) ?><?php if ($esYo) { ?> <span class="badge bg-secondary">Tú</span><?php } ?></td>
                            <td><?= e($fila['correo']) ?></td>
                            <td>
                                <select class="form-select form-select-sm sel-rol" data-id="<?= (int) $fila['id'] ?>" aria-label="Rol de <?= e($fila['nombre']) ?>"<?= $esYo ? ' disabled' : '' ?>>
                                    <option value="usuario"<?= $fila['rol'] === 'usuario' ? ' selected' : '' ?>>Usuario</option>
                                    <option value="admin"<?= $fila['rol'] === 'admin' ? ' selected' : '' ?>>Administrador</option>
                                </select>
                            </td>
                            <td>
                                <?php if ((int) $fila['activo'] === 1) { ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php } else { ?>
                                    <span class="badge bg-secondary">Desactivado</span>
                                <?php } ?>
                            </td>
                            <td class="text-center"><?= (int) $fila['publicaciones'] ?></td>
                            <td><?= e(fecha_corta($fila['creado_en'])) ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-light btn-estado" data-id="<?= (int) $fila['id'] ?>" data-activo="<?= (int) $fila['activo'] ?>"<?= $esYo ? ' disabled' : '' ?>>
                                    <?= (int) $fila['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-usuario" data-id="<?= (int) $fila['id'] ?>" data-nombre="<?= e($fila['nombre']) ?>" aria-label="Eliminar a <?= e($fila['nombre']) ?>"<?= $esYo ? ' disabled' : '' ?>>
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
