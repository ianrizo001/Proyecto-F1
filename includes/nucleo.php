<?php

require_once __DIR__ . '/../config/db.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = (string) preg_replace('#/(panel|api)$#', '', $dir);
    return rtrim($dir, '/');
}

function url(string $ruta = ''): string
{
    return base_url() . '/' . ltrim($ruta, '/');
}

function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function limpiar($valor): string
{
    if (!is_string($valor) || !mb_check_encoding($valor, 'UTF-8')) {
        return '';
    }
    $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $valor);
    return trim((string) $valor);
}

function es_ajax(): bool
{
    $xhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    $json = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    return $xhr || $json;
}

function responder_json(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function pagina_error(string $titulo, string $mensaje, int $codigo = 500): void
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . e($titulo) . '</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '<link rel="stylesheet" href="' . e(url('style.css')) . '"></head>'
        . '<body><main class="container text-center py-5"><span class="etiqueta">F1 APEX</span>'
        . '<h1>' . e($titulo) . '</h1><p>' . e($mensaje) . '</p>'
        . '<a class="btn btn-danger" href="' . e(url('index.html')) . '">Volver al inicio</a>'
        . '</main></body></html>';
    exit;
}

set_exception_handler(function (Throwable $error) {
    error_log('[F1Apex] ' . $error->getMessage() . ' en ' . $error->getFile() . ':' . $error->getLine());
    if (es_ajax()) {
        responder_json(['ok' => false, 'mensaje' => 'Ocurrió un problema en el servidor. Inténtalo de nuevo en unos minutos.'], 500);
    }
    pagina_error('Algo salió mal', 'No pudimos completar la operación. Inténtalo de nuevo en unos minutos.', 500);
});

if (session_status() === PHP_SESSION_NONE) {
    $seguro = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('F1APEXSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $seguro,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function tomar_flash(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

function cerrar_sesion(): void
{
    $_SESSION = [];
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

if (isset($_SESSION['usuario'], $_SESSION['ultimo_acceso'])
    && time() - (int) $_SESSION['ultimo_acceso'] > (int) config('sesion_minutos') * 60) {
    cerrar_sesion();
    flash('warning', 'Tu sesión expiró por inactividad. Inicia sesión de nuevo.');
}

if (isset($_SESSION['usuario']) && !defined('SESION_PASIVA')) {
    $_SESSION['ultimo_acceso'] = time();
}

function autenticado(): bool
{
    return isset($_SESSION['usuario']['id']);
}

function iniciar_sesion(array $fila): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['usuario'] = [
        'id' => (int) $fila['id'],
        'nombre' => $fila['nombre'],
        'correo' => $fila['correo'],
        'rol' => $fila['rol'],
    ];
    $_SESSION['ultimo_acceso'] = time();
}

function redirigir(string $ruta): void
{
    header('Location: ' . url($ruta));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function exigir_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        responder_json(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
    }
}

function exigir_csrf(): void
{
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_valido(is_string($token) ? $token : null)) {
        responder_json(['ok' => false, 'mensaje' => 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.'], 419);
    }
}

function requerir_login(): array
{
    $actual = $_SESSION['usuario'] ?? null;
    if ($actual) {
        $stmt = conexion()->prepare('SELECT id, nombre, correo, rol, activo FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $actual['id']]);
        $fila = $stmt->fetch();
        if ($fila && (int) $fila['activo'] === 1) {
            $_SESSION['usuario'] = [
                'id' => (int) $fila['id'],
                'nombre' => $fila['nombre'],
                'correo' => $fila['correo'],
                'rol' => $fila['rol'],
            ];
            return $_SESSION['usuario'];
        }
        cerrar_sesion();
    }
    if (es_ajax()) {
        responder_json(['ok' => false, 'mensaje' => 'Tu sesión terminó. Inicia sesión de nuevo.', 'login' => url('login.php')], 401);
    }
    flash('warning', 'Debes iniciar sesión para acceder a esta sección.');
    redirigir('login.php');
    return [];
}

function requerir_rol(array $roles): array
{
    $usuario = requerir_login();
    if (!in_array($usuario['rol'], $roles, true)) {
        if (es_ajax()) {
            responder_json(['ok' => false, 'mensaje' => 'No tienes permiso para realizar esta acción.'], 403);
        }
        flash('error', 'No tienes permiso para acceder a esa sección.');
        redirigir('panel/index.php');
    }
    return $usuario;
}

function puede_modificar(array $publicacion, array $usuario): bool
{
    return $usuario['rol'] === 'admin' || (int) $publicacion['usuario_id'] === (int) $usuario['id'];
}

function categorias(): array
{
    return ['Escuderías', 'Circuitos', 'Historia', 'Pilotos', 'Otro'];
}

function fecha_corta(?string $marca): string
{
    $tiempo = $marca ? strtotime($marca) : false;
    return $tiempo ? date('d/m/Y', $tiempo) : '';
}
