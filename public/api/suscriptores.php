<?php
require __DIR__ . '/_inicio.php';

$in = leer_entrada();
if (!empty($in['web'])) {            // campo trampa para bots: se finge éxito
    json_ok(['mensaje' => 'Gracias por suscribirte.']);
}
$correo = strtolower(trim((string)($in['correo'] ?? '')));
if ($correo === '' || strlen($correo) > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    json_error('Escribe un correo válido.', 422, ['correo' => 'Correo no válido.']);
}

$st = db()->prepare('SELECT id, activo FROM suscriptores WHERE correo = ?');
$st->execute([$correo]);
$fila = $st->fetch();

if ($fila) {
    if (!(int)$fila['activo']) {
        db()->prepare('UPDATE suscriptores SET activo = 1 WHERE id = ?')->execute([$fila['id']]);
    }
    json_ok(['correo' => $correo, 'nuevo' => false, 'mensaje' => 'Ese correo ya estaba suscrito. ¡Gracias!']);
}

db()->prepare('INSERT INTO suscriptores (correo) VALUES (?)')->execute([$correo]);
json_ok(['correo' => $correo, 'nuevo' => true, 'mensaje' => 'Listo, te suscribimos a las cartas desde los cerros.'], 201);
