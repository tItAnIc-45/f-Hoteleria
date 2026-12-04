<?php
require_once __DIR__ . '/../config/helpers.php';
$yo = requerir_rol(['admin', 'staff']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';

$pdo = db();
$cuenta = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$pend   = $cuenta('SELECT COUNT(*) FROM reservas WHERE estado = "pendiente"');
$conf   = $cuenta('SELECT COUNT(*) FROM reservas WHERE estado = "confirmada"');
$canc   = $cuenta('SELECT COUNT(*) FROM reservas WHERE estado = "cancelada"');
$ingr   = (float)$pdo->query('SELECT COALESCE(SUM(total), 0) FROM reservas WHERE estado = "confirmada"')->fetchColumn();
$subs   = $cuenta('SELECT COUNT(*) FROM suscriptores WHERE activo = 1');
$estan  = $cuenta('SELECT COUNT(*) FROM estancias WHERE activa = 1');
$todas  = max(1, $pend + $conf + $canc);

$porEstancia = $pdo->query(
    'SELECT e.nombre, COUNT(r.id) AS reservas, COALESCE(SUM(CASE WHEN r.estado <> "cancelada" THEN r.total END), 0) AS total
     FROM estancias e LEFT JOIN reservas r ON r.estancia_id = e.id GROUP BY e.id, e.nombre ORDER BY e.id'
)->fetchAll();
$maxReservas = max(1, ...array_map(fn($f) => (int)$f['reservas'], $porEstancia ?: [['reservas' => 1]]));

$st = $pdo->prepare('SELECT r.id, r.nombre, r.llegada, r.noches, r.huespedes, r.estado, e.nombre AS estancia
                     FROM reservas r JOIN estancias e ON e.id = r.estancia_id
                     WHERE r.llegada >= ? AND r.estado <> "cancelada" ORDER BY r.llegada, r.id LIMIT 5');
$st->execute([date('Y-m-d')]);
$llegadas = $st->fetchAll();

$ult = $pdo->query('SELECT r.id, r.nombre, r.llegada, r.salida, r.total, r.estado, e.nombre AS estancia
                    FROM reservas r JOIN estancias e ON e.id = r.estancia_id ORDER BY r.id DESC LIMIT 6')->fetchAll();

function cuando(string $fecha): string
{
    $d = (int)(new DateTimeImmutable('today'))->diff(new DateTimeImmutable($fecha))->days;
    return $d === 0 ? 'Hoy' : ($d === 1 ? 'Mañana' : 'En ' . $d . ' días');
}

vista_inicio('Hola, ' . explode(' ', trim($yo['nombre']))[0], 'dashboard');
$self = BASE_URL . '/admin/reservas.php';
?>
<div class="tarjetas">
  <div class="tarjeta t-pendiente"><a href="<?= e($self) ?>?estado=pendiente"><b><?= $pend ?></b><span>Reservas pendientes</span></a></div>
  <div class="tarjeta t-confirmada"><a href="<?= e($self) ?>?estado=confirmada"><b><?= $conf ?></b><span>Confirmadas</span></a></div>
  <div class="tarjeta t-cancelada"><a href="<?= e($self) ?>?estado=cancelada"><b><?= $canc ?></b><span>Canceladas</span></a></div>
  <div class="tarjeta"><b>US$ <?= number_format($ingr, 2) ?></b><span>Ingresos confirmados</span></div>
  <div class="tarjeta"><b><?= $subs ?></b><span>Suscriptores</span></div>
  <div class="tarjeta"><b><?= $estan ?></b><span>Estancias activas</span></div>
</div>

<div class="rejilla">
  <section class="panel-caja">
    <h2>Estado de las reservas</h2>
    <div class="apilada" role="img" aria-label="<?= $pend ?> pendientes, <?= $conf ?> confirmadas, <?= $canc ?> canceladas">
      <i class="pendiente" style="width:<?= round($pend / $todas * 100, 1) ?>%"></i>
      <i class="confirmada" style="width:<?= round($conf / $todas * 100, 1) ?>%"></i>
      <i class="cancelada" style="width:<?= round($canc / $todas * 100, 1) ?>%"></i>
    </div>
    <p class="leyenda">
      <span class="pendiente">Pendientes <em><?= $pend ?></em></span>
      <span class="confirmada">Confirmadas <em><?= $conf ?></em></span>
      <span class="cancelada">Canceladas <em><?= $canc ?></em></span>
    </p>
    <h2 style="margin-top:26px">Reservas por estancia</h2>
    <div class="barras">
      <?php foreach ($porEstancia as $f): ?>
        <div class="barra-fila">
          <div class="t"><span><?= e($f['nombre']) ?></span><small><?= (int)$f['reservas'] ?> · US$ <?= number_format((float)$f['total'], 0) ?></small></div>
          <div class="pista"><i style="width:<?= round((int)$f['reservas'] / $maxReservas * 100) ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel-caja">
    <h2>Próximas llegadas</h2>
    <?php if (!$llegadas): ?>
      <p class="vacio">No hay llegadas próximas.</p>
    <?php else: ?>
      <ul class="lista-llegadas">
        <?php foreach ($llegadas as $l): ?>
          <li><div><?= e($l['nombre']) ?><small><?= e($l['estancia']) ?> · <?= (int)$l['noches'] ?> n · <?= (int)$l['huespedes'] ?> pers.</small></div>
              <div class="cuando"><?= e(cuando($l['llegada'])) ?><small><?= e(date('d/m', strtotime($l['llegada']))) ?> · <?= e($l['estado']) ?></small></div></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<h2>Últimas reservas</h2>
<div class="tabla-caja">
<?php if (!$ult): ?>
  <p class="vacio">Aún no hay reservas. Cuando alguien consulte desde el sitio, aparecerá aquí.</p>
<?php else: ?>
  <table class="apilable"><thead><tr><th>ID</th><th>Huésped</th><th>Estancia</th><th>Fechas</th><th>Total</th><th>Estado</th></tr></thead><tbody>
  <?php foreach ($ult as $r): ?>
    <tr><td data-label="ID" class="num">#<?= (int)$r['id'] ?></td><td data-label="Huésped"><?= e($r['nombre']) ?></td><td data-label="Estancia"><?= e($r['estancia']) ?></td>
        <td data-label="Fechas" class="num"><?= e(date('d/m/Y', strtotime($r['llegada']))) ?> → <?= e(date('d/m/Y', strtotime($r['salida']))) ?></td>
        <td data-label="Total" class="num">US$ <?= number_format((float)$r['total'], 2) ?></td>
        <td data-label="Estado"><span class="estado <?= e($r['estado']) ?>"><?= e($r['estado']) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table>
<?php endif; ?>
</div>
<p class="pie-form"><a href="<?= e($self) ?>">Ver todas las reservas →</a></p>
<?php vista_fin();
