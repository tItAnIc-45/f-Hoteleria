<?php
require_once __DIR__ . '/helpers.php';

// Iconos del menú (SVG en línea, sin dependencias)
function icono(string $nombre): string
{
    $p = [
        'dashboard'    => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'reservas'     => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/>',
        'estancias'    => '<path d="M3 21V9l9-6 9 6v12"/><path d="M9 21v-6h6v6"/>',
        'habitaciones' => '<path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7M3 18h18M3 21v-3M21 21v-3M7 9V6h10v3"/>',
        'experiencias' => '<path d="m12 3 2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>',
        'suscriptores' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'salir'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'web'          => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nombre] ?? '') . '</svg>';
}

// Cabecera común. $clase = 'estrecho' muestra el diseño de acceso (imagen + formulario);
// cualquier otro valor muestra el panel con menú lateral.
function vista_inicio(string $titulo, string $activo = '', string $clase = '', string $imagen = 'techos'): void
{
    $GLOBALS['_vista_modo'] = $clase === 'estrecho' ? 'auth' : 'panel';
    $u = usuario_actual();
    $menu = [
        'dashboard'    => ['Dashboard',    '/admin/index.php',        ['admin', 'staff']],
        'reservas'     => ['Reservas',     '/admin/reservas.php',     ['admin', 'staff']],
        'estancias'    => ['Estancias',    '/admin/estancias.php',    ['admin']],
        'habitaciones' => ['Habitaciones', '/admin/habitaciones.php', ['admin']],
        'experiencias' => ['Experiencias', '/admin/experiencias.php', ['admin']],
        'suscriptores' => ['Suscriptores', '/admin/suscriptores.php', ['admin']],
    ];
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<meta name="color-scheme" content="light dark">'
       . '<title>' . e($titulo) . ' · Terral</title>'
       . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Mono:wght@400;500&family=Lato:wght@300;400;700&display=swap">'
       . '<link rel="stylesheet" href="' . e(BASE_URL . '/admin/admin.css') . '"></head>';

    $f = tomar_flash();
    $aviso = $f ? '<p class="aviso ' . e($f[0]) . '" role="status">' . e($f[1]) . '</p>' : '';

    // ---- Diseño de acceso (login, registro, instalación) ----
    if ($GLOBALS['_vista_modo'] === 'auth') {
        $img = preg_replace('/[^a-z0-9_-]/i', '', $imagen);
        echo '<body class="auth-pagina"><main class="auth">'
           . '<aside class="auth-img" style="background-image:linear-gradient(#0003,#000a),url(\'' . e(BASE_URL . '/img/' . $img . '.webp') . '\')">'
           . '<a class="marca" href="' . e(BASE_URL . '/') . '">TERRAL</a>'
           . '<p class="lema">Lugares para quedarse<br>sin prisa.</p></aside>'
           . '<section class="auth-form"><div class="auth-caja">'
           . '<a class="volver" href="' . e(BASE_URL . '/') . '">← Volver al sitio</a>'
           . '<h1>' . e($titulo) . '</h1>' . $aviso;
        return;
    }

    // ---- Panel con menú lateral ----
    echo '<body class="panel"><input type="checkbox" id="abrir-menu" class="abrir-menu" aria-label="Abrir menú">'
       . '<header class="movil"><label for="abrir-menu" class="hamb" aria-hidden="true"><span></span></label>'
       . '<a class="marca" href="' . e(BASE_URL . '/admin/') . '">TERRAL</a></header>'
       . '<label for="abrir-menu" class="velo"></label>'
       . '<aside class="lateral"><a class="marca" href="' . e(BASE_URL . '/admin/') . '">TERRAL<small>Panel</small></a>';
    if ($u) {
        echo '<nav aria-label="Panel">';
        foreach ($menu as $clave => [$etiqueta, $ruta, $roles]) {
            if (in_array($u['rol'], $roles, true)) {
                echo '<a href="' . e(BASE_URL . $ruta) . '"' . ($clave === $activo ? ' class="activo" aria-current="page"' : '') . '>'
                   . icono($clave) . '<span>' . e($etiqueta) . '</span></a>';
            }
        }
        echo '</nav><div class="usuario"><a class="sitio" href="' . e(BASE_URL . '/') . '">' . icono('web') . '<span>Ver sitio</span></a>'
           . '<div class="yo"><span class="avatar">' . e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) . '</span>'
           . '<div><b>' . e($u['nombre']) . '</b><small>' . e($u['rol']) . '</small></div></div>'
           . '<form method="post" action="' . e(BASE_URL . '/auth/logout.php') . '">' . csrf_campo()
           . '<button class="salir-btn">' . icono('salir') . '<span>Salir</span></button></form></div>';
    }
    echo '</aside><main class="contenido ' . e($clase) . '"><div class="cabecera"><h1>' . e($titulo) . '</h1><div class="cabecera-acciones" id="cab-acc"></div></div>' . $aviso;
}

function vista_fin(): void
{
    if (($GLOBALS['_vista_modo'] ?? 'panel') === 'auth') {
        echo '</div></section></main>' . vista_js() . '</body></html>';
        return;
    }
    echo '</main>' . vista_js() . '</body></html>';
}

// Pequeñas mejoras de uso: mostrar/ocultar contraseña, medidor y cierre del menú móvil
function vista_js(): string
{
    return <<<'JS'
<script>
document.querySelectorAll('input[type=password]').forEach(function (i) {
  var b = document.createElement('button');
  b.type = 'button'; b.className = 'ojo'; b.textContent = 'Ver'; b.setAttribute('aria-label', 'Mostrar u ocultar contraseña');
  var w = document.createElement('span'); w.className = 'clave'; i.parentNode.insertBefore(w, i); w.appendChild(i); w.appendChild(b);
  b.addEventListener('click', function () { var t = i.type === 'password'; i.type = t ? 'text' : 'password'; b.textContent = t ? 'Ocultar' : 'Ver'; });
});
var p1 = document.querySelector('input[name=password][minlength]');
if (p1 && document.querySelector('input[name=password2]')) {
  var m = document.createElement('div'); m.className = 'medidor'; m.innerHTML = '<i></i>';
  p1.parentNode.appendChild(m);
  p1.addEventListener('input', function () {
    var v = p1.value, n = (v.length >= 8) + (/[A-Z]/.test(v) && /[a-z]/.test(v)) + /\d/.test(v) + /[^A-Za-z0-9]/.test(v);
    m.firstChild.style.width = (v ? n * 25 : 0) + '%'; m.dataset.n = n;
  });
}
document.querySelectorAll('.lateral nav a').forEach(function (a) { a.addEventListener('click', function () { var c = document.getElementById('abrir-menu'); if (c) c.checked = false; }); });
</script>
JS;
}
