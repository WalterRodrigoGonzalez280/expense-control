<?php
header('Content-Type: application/json');
require_once '../../conexion/conexion.php';
require_once '../../includes/catalogo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Solo se permiten peticiones POST"]);
    exit;
}

$accion = $_POST['accion'] ?? null;

try {
   
    if ($accion === 'listar') {
        $sql = "
            SELECT c.id_categoria, c.nombre_categoria, c.fecha_creacion, c.id_estado, e.nombre AS estado
            FROM categorias c
            INNER JOIN estados e ON c.id_estado = e.id_estado
            WHERE c.es_personalizada = 0
            ORDER BY c.id_categoria DESC
        ";
        $stmt = $pdo->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    
    if ($accion === 'obtener_para_editar') {
        $id = $_POST['id'] ?? null;
        if (!$id) { echo json_encode(["error" => "ID requerido"]); exit; }

        $stmtCategoria = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
        $stmtCategoria->execute([$id]);
        $categoria = $stmtCategoria->fetch(PDO::FETCH_ASSOC);
        if (!$categoria) { echo json_encode(["error" => "Categoría no encontrada"]); exit; }

        $estados = catalogo_cacheado($pdo, 'estados', "SELECT id_estado, nombre FROM estados ORDER BY nombre");

        echo json_encode(["success"=>true, "data"=>$categoria, "estados"=>$estados]);
        exit;
    }

   
    if ($accion === 'obtener_estados') {
        echo json_encode(catalogo_cacheado($pdo, 'estados', "SELECT id_estado, nombre FROM estados ORDER BY nombre"));
        exit;
    }

    
    if ($accion === 'crear') {
        $nombre = $_POST['nombre_categoria'] ?? null;
        $estado_id = $_POST['estado_id'] ?? null;
        if (!$nombre || !$estado_id) { echo json_encode(["error" => "Todos los campos son obligatorios"]); exit; }

        $id_usuario = 1; // Admin
        $stmt = $pdo->prepare("
            INSERT INTO categorias (nombre_categoria, es_personalizada, id_estado, fecha_creacion, id_usuario)
            VALUES (?, 0, ?, NOW(), ?)
        ");
        $stmt->execute([$nombre, $estado_id, $id_usuario]);

        echo json_encode(["success"=>true, "message"=>"Categoría creada"]);
        exit;
    }


    if ($accion === 'actualizar') {
        $id = $_POST['id_categoria'] ?? null;
        $nombre = $_POST['nombre_categoria'] ?? null;
        $estado_id = $_POST['estado_id'] ?? null;
        if (!$id || !$nombre || !$estado_id) { echo json_encode(["error"=>"Datos incompletos"]); exit; }

        $stmt = $pdo->prepare("UPDATE categorias SET nombre_categoria = ?, id_estado = ? WHERE id_categoria = ?");
        $stmt->execute([$nombre, $estado_id, $id]);

        echo json_encode(["success"=>true, "message"=>"Categoría actualizada"]);
        exit;
    }

  
    if ($accion === 'borrar') {
        $id = $_POST['id_categoria'] ?? null;
        if (!$id) { echo json_encode(["error"=>"ID requerido"]); exit; }

        $stmt = $pdo->prepare("UPDATE categorias SET id_estado = 5 WHERE id_categoria = ?");
        $stmt->execute([$id]);

        echo json_encode(["success"=>true, "message"=>"Categoría eliminada"]);
        exit;
    }

    echo json_encode(["error"=>"Acción no válida"]);

} catch (PDOException $e) {
    error_log("Error en api_categorias.php: ".$e->getMessage());
    http_response_code(500);
    echo json_encode(["error"=>"Error en la base de datos"]);
}
?>