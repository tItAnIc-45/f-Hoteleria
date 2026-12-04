<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';
iniciar_sesion();

function destino_seguro(string $v): string
{
    // Solo se permite volver a páginas del panel (evita redirecciones a otros sitios)
    $base = BASE_URL . '/admin/';
    return (strpos($v, $base) === 0 && strpos($v, '//') === false) ? $v : '';
}

$error = '';
$correo = '';
$volver = destino_seguro((string)($_GET['volver'] ?? $_POST['volver'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $correo = strtolower(trim((string)($_POST['correo'] ?? '')));
    $clave  = (string)($_POST['password'] ?? '');

    $_SESSION['intentos'] = $_SESSION['intentos'] ?? ['n' => 0, 't' => 0];
    if ($_SESSION['intentos']['n'] >= 5 && time() - $_SESSION['intentos']['t'] < 60) {
        $error = 'Demasiados intentos. Espera un minuto.';
    } else {
        $st = db()->prepare('SELECT id, nombre, correo, password_hash, rol FROM usuarios WHERE correo = ? AND activo = 1');
        $st->execute([$correo]);
        $u = $st->fetch();
        if ($u && password_verify($clave, $u['password_hash'])) {
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
            }
            session_regenerate_id(true);
            unset($_SESSION['intentos']);
            $_SESSION['usuario'] = ['id' => $u['id'], 'nombre' => $u['nombre'], 'correo' => $u['correo'], 'rol' => $u['rol']];
            if (in_array($u['rol'], ['admin', 'staff'], true)) {
                redirigir($volver ?: BASE_URL . '/admin/');
            }
            redirigir(BASE_URL . '/');
        }
        $_SESSION['intentos']['n']++;
        $_SESSION['intentos']['t'] = time();
        $error = 'Correo o contraseña incorrectos.';
    }
}

vista_inicio('Iniciar sesión', '', 'estrecho', 'techos');
if ($error) {
    echo '<p class="aviso error" role="alert">' . e($error) . '</p>';
}
?>
<form class="datos" method="post" action="">
  <?= csrf_campo() ?>
  <input type="hidden" name="volver" value="<?= e($volver) ?>">
  <label>Correo<input type="email" name="correo" value="<?= e($correo) ?>" required autofocus></label>
  <label>Contraseña<input type="password" name="password" required></label>
  <button class="btn ancho">Entrar</button>
</form>
<p class="pie-form">¿No tienes cuenta? <a href="<?= e(BASE_URL) ?>/auth/registro.php">Regístrate</a></p>
<?php vista_fin();
