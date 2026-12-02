<?php

require_once __DIR__ . '/includes/nucleo.php';

if (autenticado()) {
    redirigir('panel/index.php');
}

$correo = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf'] ?? null;
    $correo = mb_strtolower(limpiar($_POST['correo'] ?? ''), 'UTF-8');
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';

    if (!csrf_valido(is_string($token) ? $token : null)) {
        flash('error', 'La sesión del formulario expiró. Inténtalo de nuevo.');
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $clave === '') {
        flash('warning', 'Escribe un correo válido y tu contraseña.');
    } else {
        $pdo = conexion();
        $stmt = $pdo->prepare(
            'SELECT id, nombre, correo, clave, rol, activo, intentos,
                    (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado
             FROM usuarios WHERE correo = :correo LIMIT 1'
        );
        $stmt->execute([':correo' => $correo]);
        $fila = $stmt->fetch();

        if ($fila && (int) $fila['bloqueado'] === 1) {
            flash('error', 'Demasiados intentos fallidos. Espera 10 minutos para volver a intentarlo.');
        } elseif ($fila && password_verify($clave, $fila['clave'])) {
            if ((int) $fila['activo'] !== 1) {
                flash('error', 'Tu cuenta está desactivada. Contacta al administrador.');
            } else {
                $stmt = $pdo->prepare('UPDATE usuarios SET intentos = 0, bloqueado_hasta = NULL WHERE id = :id');
                $stmt->execute([':id' => (int) $fila['id']]);
                if (password_needs_rehash($fila['clave'], PASSWORD_DEFAULT)) {
                    $stmt = $pdo->prepare('UPDATE usuarios SET clave = :clave WHERE id = :id');
                    $stmt->execute([':clave' => password_hash($clave, PASSWORD_DEFAULT), ':id' => (int) $fila['id']]);
                }
                iniciar_sesion($fila);
                flash('success', 'Bienvenido, ' . $fila['nombre'] . '.');
                redirigir('panel/index.php');
            }
        } else {
            if ($fila) {
                $intentos = (int) $fila['intentos'] + 1;
                if ($intentos >= 5) {
                    $stmt = $pdo->prepare('UPDATE usuarios SET intentos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = :id');
                    $stmt->execute([':id' => (int) $fila['id']]);
                } else {
                    $stmt = $pdo->prepare('UPDATE usuarios SET intentos = :intentos WHERE id = :id');
                    $stmt->execute([':intentos' => $intentos, ':id' => (int) $fila['id']]);
                }
            }
            flash('error', 'Correo o contraseña incorrectos.');
        }
    }
}

$tituloPagina = 'F1 Apex | Iniciar sesión';
$menuActivo = 'login';
require __DIR__ . '/includes/header.php';
?>
        <section class="encabezado-pagina">
            <span class="etiqueta">ACCESO PRIVADO</span>
            <h1>INICIAR <span>SESIÓN</span></h1>
            <p>Entra para gestionar tus publicaciones, imágenes y documentos de la Fórmula 1.</p>
        </section>

        <div class="auth-contenedor">
            <div class="formulario-contenedor">
                <h2>Bienvenido de nuevo</h2>
                <form method="post" action="<?= e(url('login.php')) ?>" novalidate id="form-login">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input class="form-control" type="email" id="correo" name="correo" value="<?= e($correo) ?>" placeholder="ejemplo@correo.com" autocomplete="email" maxlength="120" required>
                    </div>

                    <div class="mb-4">
                        <label for="clave" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="clave" name="clave" placeholder="Tu contraseña" autocomplete="current-password" maxlength="128" required>
                            <button class="btn btn-outline-light" type="button" data-toggle-clave="clave" aria-label="Mostrar u ocultar contraseña"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <button class="btn btn-danger w-100" type="submit">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                        Ingresar
                    </button>
                </form>
                <p class="text-center mt-4 mb-0">¿Aún no tienes cuenta? <a href="<?= e(url('registro.php')) ?>">Regístrate aquí</a></p>
            </div>
        </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
