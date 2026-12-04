<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/vista.php';

function validar_campos(array $campos, array $post): array
{
    $valores = [];
    $err = [];
    foreach ($campos as $c) {
        $n = $c['name'];
        if ($c['tipo'] === 'checkbox') {
            $valores[$n] = isset($post[$n]) ? 1 : 0;
            continue;
        }
        $v = trim((string)($post[$n] ?? ''));
        if ($v === '') {
            if (!empty($c['req'])) $err[$n] = 'Este campo es obligatorio.';
            $valores[$n] = null;
            continue;
        }
        if ($c['tipo'] === 'number') {
            if (!is_numeric($v)) { $err[$n] = 'Debe ser un número.'; }
            elseif (isset($c['min']) && (float)$v < $c['min']) { $err[$n] = 'Debe ser al menos ' . $c['min'] . '.'; }
        } elseif ($c['tipo'] === 'select') {
            if (!array_key_exists($v, $c['opciones'])) $err[$n] = 'Opción no válida.';
        } elseif (isset($c['max']) && mb_strlen($v) > $c['max']) {
            $err[$n] = 'Máximo ' . $c['max'] . ' caracteres.';
        }
        $valores[$n] = $v;
    }
    return [$valores, $err];
}

function ejecutar_crud(string $clave): void
{
    $defs = require __DIR__ . '/../config/entidades.php';
    $d = $defs[$clave];
    $pdo = db();
    $tabla = $d['tabla'];
    $self = BASE_URL . '/admin/' . $clave . '.php';
    $accion = $_GET['accion'] ?? 'lista';
    $id = (int)($_GET['id'] ?? 0);

    foreach ($d['campos'] as &$c) {
        if ($c['tipo'] === 'select') {
            $c['opciones'] = $pdo->query($c['sql'])->fetchAll(PDO::FETCH_KEY_PAIR);
        }
    }
    unset($c);

    $fila = [];
    $err = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verificar();
        if (($_POST['op'] ?? '') === 'eliminar') {
            try {
                $pdo->prepare("DELETE FROM `$tabla` WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
                flash('ok', ucfirst($d['singular']) . ' eliminada.');
            } catch (PDOException $ex) {
                flash('error', 'No se puede eliminar: tiene reservas u otros registros asociados. Desactívala en su lugar.');
            }
            redirigir($self);
        }
        [$valores, $err] = validar_campos($d['campos'], $_POST);
        if (!$err) {
            $cols = array_keys($valores);
            if ($id) {
                $set = implode(', ', array_map(fn($k) => "`$k` = ?", $cols));
                $pdo->prepare("UPDATE `$tabla` SET $set WHERE id = ?")->execute([...array_values($valores), $id]);
                flash('ok', ucfirst($d['singular']) . ' actualizada.');
            } else {
                $lista = implode(', ', array_map(fn($k) => "`$k`", $cols));
                $marcas = implode(', ', array_fill(0, count($cols), '?'));
                $pdo->prepare("INSERT INTO `$tabla` ($lista) VALUES ($marcas)")->execute(array_values($valores));
                flash('ok', ucfirst($d['singular']) . ' creada.');
            }
            redirigir($self);
        }
        $accion = $id ? 'editar' : 'nuevo';
        $fila = $_POST;
    } elseif ($accion === 'editar') {
        $st = $pdo->prepare("SELECT * FROM `$tabla` WHERE id = ?");
        $st->execute([$id]);
        $fila = $st->fetch();
        if (!$fila) {
            flash('error', 'No se encontró el registro.');
            redirigir($self);
        }
    } elseif ($accion === 'nuevo') {
        foreach ($d['campos'] as $c) {
            if (isset($c['def'])) $fila[$c['name']] = $c['def'];
        }
    }

    vista_inicio($d['titulo'], $clave);

    if ($accion === 'nuevo' || $accion === 'editar') {
        $enviado = $_SERVER['REQUEST_METHOD'] === 'POST';
        echo '<form class="datos" method="post" action="' . e($self . '?accion=' . $accion . ($id ? '&id=' . $id : '')) . '">' . csrf_campo();
        foreach ($d['campos'] as $c) {
            $n = $c['name'];
            $v = $fila[$n] ?? '';
            $msg = isset($err[$n]) ? '<span class="error-campo">' . e($err[$n]) . '</span>' : '';
            if ($c['tipo'] === 'checkbox') {
                $marcado = $enviado ? isset($fila[$n]) : !empty($v);
                echo '<label class="check"><input type="checkbox" name="' . e($n) . '" value="1"' . ($marcado ? ' checked' : '') . '> ' . e($c['label']) . '</label>';
            } elseif ($c['tipo'] === 'textarea') {
                echo '<label>' . e($c['label']) . '<textarea name="' . e($n) . '">' . e($v) . '</textarea>' . $msg . '</label>';
            } elseif ($c['tipo'] === 'select') {
                echo '<label>' . e($c['label']) . '<select name="' . e($n) . '"><option value="">— elige —</option>';
                foreach ($c['opciones'] as $val => $txt) {
                    echo '<option value="' . e($val) . '"' . ((string)$v === (string)$val ? ' selected' : '') . '>' . e($txt) . '</option>';
                }
                echo '</select>' . $msg . '</label>';
            } else {
                $extra = $c['tipo'] === 'number'
                    ? ' step="' . e($c['step'] ?? '1') . '"' . (isset($c['min']) ? ' min="' . e($c['min']) . '"' : '')
                    : (isset($c['max']) ? ' maxlength="' . (int)$c['max'] . '"' : '');
                $lista = $n === 'imagen' ? ' list="imagenes"' : '';
                $vista = ($n === 'imagen' && $v !== '' && preg_match('/^[\w-]+$/', (string)$v))
                    ? '<img class="vista-imagen" src="' . e(BASE_URL . '/img/' . $v . '.webp') . '" alt="Vista previa" onerror="this.remove()">' : '';
                echo '<label>' . e($c['label']) . '<input type="' . e($c['tipo']) . '" name="' . e($n) . '" value="' . e($v) . '"'
                   . (!empty($c['req']) ? ' required' : '') . $extra . $lista . '>' . $msg . $vista . '</label>';
                if ($n === 'imagen') {
                    echo '<datalist id="imagenes">';
                    foreach (glob(__DIR__ . '/../img/*.webp') ?: [] as $ruta) echo '<option value="' . e(basename($ruta, '.webp')) . '">';
                    echo '</datalist>';
                }
            }
        }
        echo '<div class="acciones"><button class="btn">Guardar</button><a class="btn claro" href="' . e($self) . '">Cancelar</a></div></form>';
        vista_fin();
        return;
    }

    $filas = $pdo->query($d['lista_sql'])->fetchAll();
    echo '<div class="barra"><span class="etiqueta">' . count($filas) . ' registros</span><a class="btn" style="margin-left:auto" href="' . e($self . '?accion=nuevo') . '">+ Nueva ' . e($d['singular']) . '</a></div>';
    if (!$filas) {
        echo '<div class="tabla-caja"><p class="vacio">Todavía no hay registros.</p></div>';
        vista_fin();
        return;
    }
    echo '<div class="tabla-caja"><table class="apilable"><thead><tr>';
    foreach ($d['lista_cols'] as $et) echo '<th>' . e($et) . '</th>';
    echo '<th></th></tr></thead><tbody>';
    foreach ($filas as $f) {
        echo '<tr>';
        foreach ($d['lista_cols'] as $col => $et) {
            $v = $f[$col];
            $num = in_array($col, ['id', 'precio_noche', 'precio_persona', 'm2', 'capacidad'], true) ? ' class="num"' : '';
            $txt = $col === 'activa'
                ? '<span class="estado ' . ($v ? 'confirmada' : 'cancelada') . '">' . ($v ? 'Activa' : 'Inactiva') . '</span>'
                : e($v);
            echo '<td data-label="' . e($d['lista_cols'][$col]) . '"' . $num . '>' . $txt . '</td>';
        }
        echo '<td class="sin-etiqueta"><div class="acciones"><a class="btn chico claro" href="' . e($self . '?accion=editar&id=' . $f['id']) . '">Editar</a>'
           . '<form method="post" action="' . e($self) . '" onsubmit="return confirm(\'¿Eliminar este registro?\')">' . csrf_campo()
           . '<input type="hidden" name="op" value="eliminar"><input type="hidden" name="id" value="' . (int)$f['id'] . '">'
           . '<button class="btn chico peligro">Eliminar</button></form></div></td></tr>';
    }
    echo '</tbody></table></div>';
    vista_fin();
}
