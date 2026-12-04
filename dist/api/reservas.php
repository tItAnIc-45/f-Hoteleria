<?php
require __DIR__ . '/_inicio.php';

$in = leer_entrada();
if (!empty($in['web'])) {            // campo trampa para bots: se finge éxito
    json_ok(['id' => 0, 'estado' => 'pendiente'], 201);
}

$err = [];

// --- Huésped ---
$nombre   = trim((string)($in['nombre'] ?? ''));
$correo   = strtolower(trim((string)($in['correo'] ?? '')));
$telefono = trim((string)($in['telefono'] ?? ''));
if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) $err['nombre'] = 'Escribe tu nombre (2 a 100 caracteres).';
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 150) $err['correo'] = 'Escribe un correo válido.';
if ($telefono !== '' && !preg_match('/^[0-9 +().-]{6,25}$/', $telefono)) $err['telefono'] = 'Teléfono no válido.';

// --- Estancia y huéspedes ---
$estancia = null;
$estanciaId = filter_var($in['estancia_id'] ?? null, FILTER_VALIDATE_INT);
if (!$estanciaId) {
    $err['estancia_id'] = 'Elige un alojamiento.';
} else {
    $st = db()->prepare('SELECT id, nombre, precio_noche, capacidad FROM estancias WHERE id = ? AND activa = 1');
    $st->execute([$estanciaId]);
    $estancia = $st->fetch();
    if (!$estancia) $err['estancia_id'] = 'Ese alojamiento no está disponible.';
}

// Habitación (opcional): si se elige una, su precio y su capacidad mandan
$habitacion = null;
$habId = $in['habitacion_id'] ?? null;
if ($habId !== null && $habId !== '') {
    $habId = filter_var($habId, FILTER_VALIDATE_INT);
    $st = db()->prepare('SELECT id, estancia_id, nombre, precio_noche, capacidad FROM habitaciones WHERE id = ? AND activa = 1');
    $st->execute([$habId ?: 0]);
    $habitacion = $st->fetch();
    if (!$habitacion || ($estancia && (int)$habitacion['estancia_id'] !== (int)$estancia['id'])) {
        $err['habitacion_id'] = 'Esa habitación no está disponible en este alojamiento.';
        $habitacion = null;
    }
}

$huespedes = filter_var($in['huespedes'] ?? null, FILTER_VALIDATE_INT);
$limite = $habitacion ? (int)$habitacion['capacidad'] : ($estancia ? (int)$estancia['capacidad'] : 0);
if (!$huespedes || $huespedes < 1) {
    $err['huespedes'] = 'Indica cuántos huéspedes son.';
} elseif ($limite && $huespedes > $limite) {
    $err['huespedes'] = ($habitacion ? 'Esta habitación' : 'Este alojamiento') . ' admite hasta ' . $limite . ' huéspedes.';
}

// --- Fechas ---
$llegada = fecha_valida($in['llegada'] ?? null);
$salida  = fecha_valida($in['salida'] ?? null);
$noches  = 0;
if (!$llegada) $err['llegada'] = 'Fecha de llegada no válida (AAAA-MM-DD).';
if (!$salida)  $err['salida']  = 'Fecha de salida no válida (AAAA-MM-DD).';
if ($llegada && $salida) {
    if ($llegada < new DateTimeImmutable('today')) {
        $err['llegada'] = 'La llegada no puede ser en el pasado.';
    } elseif ($salida <= $llegada) {
        $err['salida'] = 'La salida debe ser posterior a la llegada.';
    } else {
        $noches = (int)$llegada->diff($salida)->days;
        if ($noches > 30) $err['salida'] = 'La estancia máxima es de 30 noches.';
    }
}

// --- Experiencias (ids o nombres) ---
$pedidas = $in['experiencias'] ?? [];
if (!is_array($pedidas)) $pedidas = [];
$catalogo = db()->query('SELECT id, nombre, precio_persona FROM experiencias WHERE activa = 1')->fetchAll();
$porId = $porNombre = [];
foreach ($catalogo as $x) {
    $porId[(int)$x['id']] = $x;
    $porNombre[mb_strtolower($x['nombre'])] = $x;
}
$elegidas = [];
foreach ($pedidas as $p) {
    $x = (is_int($p) || (is_string($p) && ctype_digit($p)))
        ? ($porId[(int)$p] ?? null)
        : (is_string($p) ? ($porNombre[mb_strtolower(trim($p))] ?? null) : null);
    if (!$x) { $err['experiencias'] = 'Hay una experiencia que no existe.'; break; }
    $elegidas[(int)$x['id']] = $x;
}

if ($err) {
    json_error('Revisa los datos de tu reserva.', 422, $err);
}

// El total lo calcula el servidor con los precios de la base de datos
$precioNoche = $habitacion ? (float)$habitacion['precio_noche'] : (float)$estancia['precio_noche'];
$total = $noches * $precioNoche;
foreach ($elegidas as $x) {
    $total += (float)$x['precio_persona'] * $huespedes;
}
$snapshot = array_values(array_map(fn($x) => [
    'id' => (int)$x['id'], 'nombre' => $x['nombre'], 'precio_persona' => (float)$x['precio_persona'],
], $elegidas));

db()->prepare(
    'INSERT INTO reservas (estancia_id, habitacion_id, nombre, correo, telefono, llegada, salida, noches, huespedes, experiencias, total)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
)->execute([
    $estancia['id'], $habitacion ? $habitacion['id'] : null, $nombre, $correo, $telefono !== '' ? $telefono : null,
    $llegada->format('Y-m-d'), $salida->format('Y-m-d'), $noches, $huespedes,
    $snapshot ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null, round($total, 2),
]);

json_ok([
    'id'           => (int)db()->lastInsertId(),
    'estado'       => 'pendiente',
    'estancia'     => $estancia['nombre'],
    'habitacion'   => $habitacion ? $habitacion['nombre'] : null,
    'llegada'      => $llegada->format('Y-m-d'),
    'salida'       => $salida->format('Y-m-d'),
    'noches'       => $noches,
    'huespedes'    => $huespedes,
    'experiencias' => array_column($snapshot, 'nombre'),
    'total'        => round($total, 2),
    'mensaje'      => 'Recibimos tu consulta. Confirmaremos la disponibilidad antes de cualquier pago.',
], 201);
