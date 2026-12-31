<?php
session_start();
require_once __DIR__ . '/../../conexion/conexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'No estás logueado']);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST['nombre'] ?? '');

    if (empty($nombre)) {
        echo json_encode(['status' => 'error', 'message' => 'El nombre es obligatorio']);
        exit;
    }

    try {
     
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM categorias 
            WHERE LOWER(nombre_categoria) = LOWER(:nombre)
              AND (
                  id_usuario = :id_usuario    -- categoría del usuario actual
                  OR es_personalizada = 0     -- categoría global
              )
        ");
        $stmt->execute([
            ':id_usuario' => $_SESSION['usuario_id'],
            ':nombre'     => $nombre
        ]);

        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Ya existe una categoría con ese nombre (global o personal)']);
            exit;
        }

     
        $stmt = $pdo->prepare("
            INSERT INTO categorias 
            (id_usuario, nombre_categoria, es_personalizada, id_estado) 
            VALUES (:id_usuario, :nombre_categoria, :es_personalizada, :id_estado)
        ");
        $stmt->execute([
            ':id_usuario'       => $_SESSION['usuario_id'],
            ':nombre_categoria' => $nombre,
            ':es_personalizada' => 1,
            ':id_estado'        => 2
        ]);

        echo json_encode(['status' => 'ok', 'message' => 'Categoría creada correctamente']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar: ' . $e->getMessage()]);
    }

} else {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
}
