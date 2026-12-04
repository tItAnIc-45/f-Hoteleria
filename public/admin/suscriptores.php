<?php
require_once __DIR__ . '/../config/helpers.php';
requerir_rol(['admin']);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';

$filas = db()->query('SELECT id, correo, activo, creado_en FROM suscriptores ORDER BY id DESC')->fetchAll();

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="suscriptores.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['id', 'correo', 'activo', 'fecha']);
    foreach ($filas as $f) fputcsv($o, [$f['id'], $f['correo'], $f['activo'], $f['creado_en']]);
    exit;
}

vista_inicio('Suscriptores', 'suscriptores');
$activos = count(array_filter($filas, fn($f) => $f['activo']));
echo '<div class="barra"><span class="etiqueta">' . count($filas) . ' en total · ' . $activos . ' activos</span> '
   . '<a class="btn claro chico" style="margin-left:auto" href="?csv=1">Descargar CSV</a></div><div class="tabla-caja">';
if (!$filas) {
    echo '<p class="vacio">Aún no hay suscriptores.</p>';
} else {
    echo '<table class="apilable"><thead><tr><th>ID</th><th>Correo</th><th>Activo</th><th>Fecha</th></tr></thead><tbody>';
    foreach ($filas as $f) {
        echo '<tr><td data-label="ID" class="num">#' . (int)$f['id'] . '</td><td data-label="Correo">' . e($f['correo'])
           . '</td><td data-label="Activo"><span class="estado ' . ($f['activo'] ? 'confirmada' : 'cancelada') . '">' . ($f['activo'] ? 'Activo' : 'Baja')
           . '</span></td><td data-label="Fecha" class="num">' . e(date('d/m/Y H:i', strtotime($f['creado_en']))) . '</td></tr>';
    }
    echo '</tbody></table>';
}
echo '</div>';
vista_fin();
