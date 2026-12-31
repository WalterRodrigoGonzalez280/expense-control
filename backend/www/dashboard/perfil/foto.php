<?php
// Sirve la foto de perfil del usuario logueado como recurso cacheable.
session_cache_limiter('none');
session_start();
require_once '../../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit;
}

$stmt = $pdo->prepare("SELECT foto, foto_tipo FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['usuario_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario || $usuario['foto'] === null || empty($usuario['foto_tipo'])) {
    http_response_code(404);
    exit;
}

$tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$tipo = in_array($usuario['foto_tipo'], $tiposPermitidos, true) ? $usuario['foto_tipo'] : 'application/octet-stream';

$etag = '"' . md5($usuario['foto']) . '"';
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

header('Content-Type: ' . $tipo);
header('Content-Length: ' . strlen($usuario['foto']));
header('Cache-Control: private, max-age=31536000, immutable');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
echo $usuario['foto'];
