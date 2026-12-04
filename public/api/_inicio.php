<?php
// Arranque común de los endpoints: CORS, JSON y manejo de errores.
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && in_array($origen, ORIGENES_PERMITIDOS, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
set_exception_handler(function (Throwable $ex) {
    error_log('[terral api] ' . $ex->getMessage());
    json_error('Error interno del servidor. Inténtalo de nuevo.', 500);
});
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST, OPTIONS');
    json_error('Método no permitido. Usa POST.', 405);
}
