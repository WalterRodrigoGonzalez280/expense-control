<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

chdir(__DIR__);
require_once __DIR__ . '/../conexion/conexion.php';

$tipo = $argv[1] ?? '';
$correo = $argv[2] ?? '';
$token = $argv[3] ?? '';

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $token === '') {
    error_log("Correo en segundo plano: parámetros inválidos");
    exit(1);
}

if ($tipo === 'activacion') {
    require_once __DIR__ . '/enviar_correo.php';
    $resultado = enviarTokenPorEmail($correo, $token);
} elseif ($tipo === 'cambio') {
    require_once __DIR__ . '/../login/enviar_correo_cambio.php';
    $resultado = enviarTokenPorEmail($correo, $token);
} else {
    error_log("Correo en segundo plano: tipo desconocido ($tipo)");
    exit(1);
}

if ($resultado !== true) {
    $detalle = is_string($resultado) ? $resultado : 'error desconocido';
    error_log("Error enviando correo ($tipo) a $correo: $detalle");
    exit(1);
}
