<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';
iniciar_sesion();

$hay = (int)db()->query('SELECT COUNT(*) FROM usuarios WHERE rol = "admin"')->fetchColumn();
if ($hay > 0) {
    redirigir(BASE_URL . '/auth/login.php');
}

$err = [];
$nombre = $correo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $correo = strtolower(trim((string)($_POST['correo'] ?? '')));
    $p1 = (string)($_POST['password'] ?? '');
    if (mb_strlen($nombre) < 2) $err[] = 'Escribe tu nombre.';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $err[] = 'Escribe un correo válido.';
    if (strlen($p1) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
    if (!$err) {
        db()->prepare('INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (?, ?, ?, "admin")')
            ->execute([$nombre, $correo, password_hash($p1, PASSWORD_DEFAULT)]);
        flash('ok', 'Administrador creado. Ya puedes iniciar sesión.');
        redirigir(BASE_URL . '/auth/login.php');
    }
}

vista_inicio('Crear primer administrador', '', 'estrecho', 'terrazas');
foreach ($err as $m) echo '<p class="aviso error">' . e($m) . '</p>';
?>
<form class="datos" method="post" action="">
  <?= csrf_campo() ?>
  <label>Nombre<input type="text" name="nombre" value="<?= e($nombre) ?>" required></label>
  <label>Correo<input type="email" name="correo" value="<?= e($correo) ?>" required></label>
  <label>Contraseña (mínimo 8)<input type="password" name="password" required minlength="8"></label>
  <button class="btn ancho">Crear administrador</button>
</form>
<p class="pie-form">Esta página se desactiva sola cuando ya existe un administrador.</p>
<?php vista_fin();
