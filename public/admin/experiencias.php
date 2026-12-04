<?php
require_once __DIR__ . '/../config/helpers.php';
requerir_rol(['admin']);
require_once __DIR__ . '/_crud.php';
ejecutar_crud('experiencias');
