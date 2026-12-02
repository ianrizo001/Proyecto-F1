<?php

require_once __DIR__ . '/includes/nucleo.php';

if (autenticado()) {
    redirigir('panel/index.php');
}

$nombre = '';
$correo = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf'] ?? null;
    $nombre = limpiar($_POST['nombre'] ?? '');
    $correo = mb_strtolower(limpiar($_POST['correo'] ?? ''), 'UTF-8');
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $confirmar = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';

    $errores = [];
    if (!csrf_valido(is_string($token) ? $token : null)) {
        $errores[] = 'La sesión del formulario expiró. Inténtalo de nuevo.';
    }
    $largoNombre = mb_strlen($nombre, 'UTF-8');
    if ($largoNombre < 3 || $largoNombre > 80) {
        $errores[] = 'El nombre debe tener entre 3 y 80 caracteres.';
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo, 'UTF-8') > 120) {
        $errores[] = 'Escribe un correo electrónico válido.';
    }
    if (strlen($clave) < 8 || strlen($clave) > 128 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
    }
    if ($clave !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {
        $pdo = conexion();
        try {
            $total = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
            $rol = $total === 0 ? 'admin' : 'usuario';
            $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, :rol)');
            $stmt->execute([
                ':nombre' => $nombre,
                ':correo' => $correo,
                ':clave' => password_hash($clave, PASSWORD_DEFAULT),
                ':rol' => $rol,
            ]);
            flash('success', $rol === 'admin'
                ? 'Cuenta de administrador creada. Ya puedes iniciar sesión.'
                : 'Cuenta creada correctamente. Ya puedes iniciar sesión.');
            redirigir('login.php');
        } catch (PDOException $excepcion) {
            if ($excepcion->getCode() === '23000') {
                $errores[] = 'Ya existe una cuenta registrada con ese correo.';
            } else {
                error_log('[F1Apex] ' . $excepcion->getMessage());
                $errores[] = 'No se pudo crear la cuenta. Inténtalo de nuevo más tarde.';
            }
        }
    }

    foreach ($errores as $mensaje) {
        flash('warning', $mensaje);
    }
}

$tituloPagina = 'F1 Apex | Crear cuenta';
$menuActivo = 'login';
require __DIR__ . '/includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta">ÚNETE A LA COMUNIDAD</span>
            <h1>CREAR <span>CUENTA</span></h1>
            <p>Regístrate para publicar contenido sobre escuderías, circuitos y la historia de la Fórmula 1.</p>
        </section>

        <div class="auth-contenedor">
            <div class="formulario-contenedor">
                <h2>Datos de acceso</h2>
                <form method="post" action="<?= e(url('registro.php')) ?>" novalidate id="form-registro">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre completo</label>
                        <input class="form-control" type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" placeholder="Escribe tu nombre" minlength="3" maxlength="80" autocomplete="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input class="form-control" type="email" id="correo" name="correo" value="<?= e($correo) ?>" placeholder="ejemplo@correo.com" maxlength="120" autocomplete="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="clave" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="clave" name="clave" placeholder="Mínimo 8 caracteres, letras y números" minlength="8" maxlength="128" autocomplete="new-password" required>
                            <button class="btn btn-outline-light" type="button" data-toggle-clave="clave" aria-label="Mostrar u ocultar contraseña"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirmar" class="form-label">Confirmar contraseña</label>
                        <input class="form-control" type="password" id="confirmar" name="confirmar" placeholder="Repite la contraseña" minlength="8" maxlength="128" autocomplete="new-password" required>
                    </div>

                    <button class="btn btn-danger w-100" type="submit">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        Crear cuenta
                    </button>
                </form>
                <p class="text-center mt-4 mb-0">¿Ya tienes cuenta? <a href="<?= e(url('login.php')) ?>">Inicia sesión</a></p>
            </div>
        </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
