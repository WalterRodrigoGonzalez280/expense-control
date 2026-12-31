<?php
session_start();
require_once '../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    exit('No autenticado');
}

$id = $_POST['id'] ?? null;
$usuario_id = $_SESSION['usuario_id'];

if (!$id) {
    http_response_code(400);
    exit('Falta ID');
}

try {
    $stmt = $pdo->prepare("
        UPDATE notificaciones
        SET estado_id = 2, fecha_lectura = NOW()
        WHERE id_notificacion = ? AND usuario_id = ?
    ");
    $stmt->execute([$id, $usuario_id]);
    echo 'OK';
} catch (PDOException $e) {
    http_response_code(500);
    echo 'Error: ' . $e->getMessage();
}
