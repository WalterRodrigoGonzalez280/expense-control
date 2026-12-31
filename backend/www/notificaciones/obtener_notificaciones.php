<?php
session_start();
require_once '../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

try {
    // Solo las columnas que consume el dropdown y tope de 20 mas recientes.
    $stmt = $pdo->prepare("SELECT n.id_notificacion, n.tipo, n.mensaje, n.estado_id, n.fecha_creacion
        FROM notificaciones n
        JOIN configuraciones_usuario c ON c.usuario_id = n.usuario_id
        WHERE n.usuario_id = ? AND c.notificaciones_app = 1 AND n.estado_id = 1
        ORDER BY n.fecha_creacion DESC
        LIMIT 20
    ");
    $stmt->bindValue(1, $usuario_id, PDO::PARAM_INT);
    $stmt->execute();
    $notificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($notificaciones);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
