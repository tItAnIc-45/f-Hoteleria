<?php
// Valores por defecto para XAMPP. Para cambiarlos crea config/config.local.php
// (ese archivo NO se sube a Git). Mira config.example.php.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'terral');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
// Ruta del proyecto en el servidor (http://localhost/terral -> '/terral')
defined('BASE_URL') || define('BASE_URL', '/terral');
// Orígenes que pueden llamar a la API desde el navegador (Vite dev/preview incluidos)
defined('ORIGENES_PERMITIDOS') || define('ORIGENES_PERMITIDOS', [
    'http://localhost', 'http://127.0.0.1',
    'http://localhost:5173', 'http://127.0.0.1:5173',
    'http://localhost:4173', 'http://127.0.0.1:4173',
]);
