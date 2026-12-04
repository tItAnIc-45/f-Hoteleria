<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set('America/Lima');

// ---------- Sesión ----------
function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('terral_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function usuario_actual(): ?array
{
    iniciar_sesion();
    return $_SESSION['usuario'] ?? null;
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Exige sesión y uno de los roles. Vuelve a comprobar el rol en la base de datos
// para que un usuario desactivado o degradado pierda el acceso de inmediato.
function requerir_rol(array $roles): array
{
    require_once __DIR__ . '/db.php';
    $u = usuario_actual();
    if (!$u) {
        redirigir(BASE_URL . '/auth/login.php?volver=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    $st = db()->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? AND activo = 1');
    $st->execute([$u['id']]);
    $fila = $st->fetch();
    if (!$fila) {
        $_SESSION = [];
        session_destroy();
        redirigir(BASE_URL . '/auth/login.php');
    }
    $_SESSION['usuario'] = $fila;
    if (!in_array($fila['rol'], $roles, true)) {
        http_response_code(403);
        require_once __DIR__ . '/vista.php';
        vista_inicio('Acceso denegado');
        echo '<p>No tienes permiso para ver esta página.</p>';
        vista_fin();
        exit;
    }
    return $fila;
}

// ---------- Seguridad ----------
function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    iniciar_sesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    iniciar_sesion();
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Sesión caducada o petición no válida. Vuelve atrás y recarga la página.');
    }
}

// ---------- Mensajes entre páginas ----------
function flash(string $tipo, string $texto): void
{
    iniciar_sesion();
    $_SESSION['flash'] = [$tipo, $texto];
}

function tomar_flash(): ?array
{
    iniciar_sesion();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- API ----------
function json_ok($datos = null, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode(['ok' => true, 'datos' => $datos], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $mensaje, int $codigo = 400, array $errores = []): void
{
    http_response_code($codigo);
    $r = ['ok' => false, 'error' => $mensaje];
    if ($errores) {
        $r['errores'] = $errores;
    }
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

function leer_entrada(): array
{
    $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipo, 'application/json') !== false) {
        $d = json_decode(file_get_contents('php://input'), true);
        if (!is_array($d)) {
            json_error('El cuerpo debe ser un JSON válido.', 400);
        }
        return $d;
    }
    return $_POST;
}

function fecha_valida($v): ?DateTimeImmutable
{
    if (!is_string($v)) {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $d : null;
}
