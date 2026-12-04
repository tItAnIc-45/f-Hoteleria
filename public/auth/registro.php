<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';
iniciar_sesion();

$err = [];
$nombre = $correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $correo = strtolower(trim((string)($_POST['correo'] ?? '')));
    $p1 = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['password2'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) $err['nombre'] = 'Escribe tu nombre (2 a 100 caracteres).';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) $err['correo'] = 'Escribe un correo válido.';
    if (strlen($p1) < 8) $err['password'] = 'La contraseña debe tener al menos 8 caracteres.';
    elseif ($p1 !== $p2) $err['password2'] = 'Las contraseñas no coinciden.';

    if (!$err) {
        $st = db()->prepare('SELECT 1 FROM usuarios WHERE correo = ?');
        $st->execute([$correo]);
        if ($st->fetch()) {
            $err['correo'] = 'Ese correo ya está registrado.';
        } else {
            // El registro público SIEMPRE crea huéspedes; admin y staff los asigna un admin.
            db()->prepare('INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES (?, ?, ?, "huesped")')
                ->execute([$nombre, $correo, password_hash($p1, PASSWORD_DEFAULT)]);
            $id = (int)db()->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'rol' => 'huesped'];
            redirigir(BASE_URL . '/');
        }
    }
}

vista_inicio('Crear cuenta', '', 'estrecho', 'salon');
$campo = fn($k) => isset($err[$k]) ? '<span class="error-campo">' . e($err[$k]) . '</span>' : '';
?>
<form class="datos" method="post" action="">
  <?= csrf_campo() ?>
  <label>Nombre<input type="text" name="nombre" value="<?= e($nombre) ?>" required maxlength="100"><?= $campo('nombre') ?></label>
  <label>Correo<input type="email" name="correo" value="<?= e($correo) ?>" required maxlength="150"><?= $campo('correo') ?></label>
  <label>Contraseña (mínimo 8)<input type="password" name="password" required minlength="8"><?= $campo('password') ?></label>
  <label>Repite la contraseña<input type="password" name="password2" required minlength="8"><?= $campo('password2') ?></label>
  <button class="btn ancho">Crear cuenta</button>
</form>
<p class="pie-form">¿Ya tienes cuenta? <a href="<?= e(BASE_URL) ?>/auth/login.php">Inicia sesión</a></p>
<?php vista_fin();
