<?php
require_once __DIR__ . '/../config/helpers.php';
requerir_rol(['admin', 'staff']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';

$estados = ['pendiente', 'confirmada', 'cancelada'];
$filtro = in_array($_GET['estado'] ?? '', $estados, true) ? $_GET['estado'] : '';
$q = trim((string)($_GET['q'] ?? ''));
$self = BASE_URL . '/admin/reservas.php';

// Dirección de vuelta que conserva filtro y búsqueda
$volverA = function (string $estado, string $busca) use ($self, $estados): string {
    $p = [];
    if (in_array($estado, $estados, true)) $p['estado'] = $estado;
    if ($busca !== '') $p['q'] = mb_substr($busca, 0, 80);
    return $self . ($p ? '?' . http_build_query($p) : '');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nuevo = ['confirmar' => 'confirmada', 'cancelar' => 'cancelada'][$_POST['accion'] ?? ''] ?? null;
    $id = (int)($_POST['id'] ?? 0);
    if ($nuevo && $id) {
        $st = db()->prepare('UPDATE reservas SET estado = ? WHERE id = ?');
        $st->execute([$nuevo, $id]);
        flash('ok', 'Reserva #' . $id . ' ' . $nuevo . '.');
    }
    redirigir($volverA((string)($_POST['filtro'] ?? ''), (string)($_POST['q'] ?? '')));
}

// Contadores para las pestañas
$conteo = array_fill_keys($estados, 0);
foreach (db()->query('SELECT estado, COUNT(*) AS n FROM reservas GROUP BY estado')->fetchAll() as $c) {
    $conteo[$c['estado']] = (int)$c['n'];
}

$where = [];
$args = [];
if ($filtro) { $where[] = 'r.estado = ?'; $args[] = $filtro; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(r.nombre LIKE ? OR r.correo LIKE ? OR e.nombre LIKE ? OR r.id = ?)';
    array_push($args, $like, $like, $like, ctype_digit(ltrim($q, '#')) ? (int)ltrim($q, '#') : 0);
}
$sql = 'SELECT r.*, e.nombre AS estancia, h.nombre AS habitacion FROM reservas r JOIN estancias e ON e.id = r.estancia_id LEFT JOIN habitaciones h ON h.id = r.habitacion_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.id DESC LIMIT 200';
$st = db()->prepare($sql);
$st->execute($args);
$filas = $st->fetchAll();

vista_inicio('Reservas', 'reservas');
echo '<div class="barra">';
$tab = fn($href, $act, $txt, $n) => '<a class="btn claro' . ($act ? ' activo' : '') . '" href="' . e($href) . '">' . e($txt) . ' <span class="cuenta">' . (int)$n . '</span></a>';
echo $tab($self . ($q !== '' ? '?q=' . urlencode($q) : ''), $filtro === '', 'Todas', array_sum($conteo));
foreach ($estados as $s) {
    echo $tab($self . '?estado=' . $s . ($q !== '' ? '&q=' . urlencode($q) : ''), $filtro === $s, ucfirst($s) . 's', $conteo[$s]);
}
echo '<form class="buscar" method="get" action="' . e($self) . '" role="search">'
   . ($filtro ? '<input type="hidden" name="estado" value="' . e($filtro) . '">' : '')
   . '<input type="search" name="q" value="' . e($q) . '" placeholder="Buscar nombre, correo o #" aria-label="Buscar reservas">'
   . '<button class="btn claro">Buscar</button>' . ($q !== '' ? '<a class="btn claro" href="' . e($volverA($filtro, '')) . '">Limpiar</a>' : '') . '</form>';
echo '</div><div class="tabla-caja">';
if (!$filas) {
    echo '<p class="vacio">' . ($q !== '' ? 'Ninguna reserva coincide con «' . e($q) . '».' : 'No hay reservas para mostrar.') . '</p>';
} else {
    echo '<table class="apilable"><thead><tr><th>ID</th><th>Huésped</th><th>Estancia</th><th>Fechas</th><th>Huésp.</th><th>Experiencias</th><th>Total</th><th>Estado</th></tr></thead><tbody>';
    foreach ($filas as $r) {
        $exps = $r['experiencias'] ? array_column(json_decode($r['experiencias'], true) ?: [], 'nombre') : [];
        echo '<tr><td data-label="ID" class="num">#' . (int)$r['id'] . '<small>' . e(date('d/m H:i', strtotime($r['creado_en']))) . '</small></td>'
           . '<td data-label="Huésped">' . e($r['nombre']) . '<small><a href="mailto:' . e($r['correo']) . '">' . e($r['correo']) . '</a></small>'
           . ($r['telefono'] ? '<small>' . e($r['telefono']) . '</small>' : '') . '</td>'
           . '<td data-label="Estancia">' . e($r['estancia']) . ($r['habitacion'] ? '<small>' . e($r['habitacion']) . '</small>' : '') . '</td>'
           . '<td data-label="Fechas" class="num">' . e(date('d/m/Y', strtotime($r['llegada']))) . ' → ' . e(date('d/m/Y', strtotime($r['salida']))) . '<small>' . (int)$r['noches'] . ' noches</small></td>'
           . '<td data-label="Huéspedes">' . (int)$r['huespedes'] . '</td>'
           . '<td data-label="Experiencias">' . ($exps ? '<div class="chips">' . implode('', array_map(fn($x) => '<span>' . e($x) . '</span>', $exps)) . '</div>' : '—') . '</td>'
           . '<td data-label="Total" class="num">US$ ' . number_format((float)$r['total'], 2) . '</td>'
           . '<td data-label="Estado"><span class="estado ' . e($r['estado']) . '">' . e($r['estado']) . '</span><div class="acciones" style="margin-top:8px">';
        foreach (['confirmar' => ['confirmada', 'Confirmar', ''], 'cancelar' => ['cancelada', 'Cancelar', ' peligro']] as $acc => [$dest, $txt, $cls]) {
            if ($r['estado'] !== $dest) {
                $conf = $acc === 'cancelar' ? ' onsubmit="return confirm(\'¿Cancelar la reserva #' . (int)$r['id'] . '?\')"' : '';
                echo '<form method="post" action="' . e($self) . '"' . $conf . '>' . csrf_campo()
                   . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="accion" value="' . $acc . '">'
                   . '<input type="hidden" name="filtro" value="' . e($filtro) . '"><input type="hidden" name="q" value="' . e($q) . '">'
                   . '<button class="btn chico' . $cls . '">' . $txt . '</button></form>';
            }
        }
        echo '</div></td></tr>';
    }
    echo '</tbody></table>';
}
echo '</div>';
if (count($filas) === 200) echo '<p class="pie-form">Mostrando las 200 más recientes. Usa la búsqueda para acotar.</p>';
vista_fin();
