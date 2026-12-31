<?php
header('Content-Type: application/json');
require_once '../../conexion/conexion.php';

session_start();
$id_usuario = $_SESSION['usuario_id'] ?? 1; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error'=>'Solo POST permitido']);
    exit;
}

$accion = $_POST['accion'] ?? null;

try {

  
    if($accion === 'listar'){
        $stmt = $pdo->prepare("
            SELECT id_categoria, nombre_categoria, fecha_creacion, id_estado
            FROM categorias
            WHERE id_usuario = ?
            ORDER BY id_categoria DESC
        ");
        $stmt->execute([$id_usuario]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if($accion === 'obtener_para_editar'){
        $id = $_POST['id'] ?? null;
        if(!$id){ echo json_encode(['error'=>'ID requerido']); exit; }

        $stmt = $pdo->prepare("SELECT id_categoria, nombre_categoria FROM categorias WHERE id_categoria=? AND id_usuario=?");
        $stmt->execute([$id,$id_usuario]);
        $cat = $stmt->fetch(PDO::FETCH_ASSOC);

        if(!$cat){ echo json_encode(['error'=>'Categoría no encontrada']); exit; }
        echo json_encode(['success'=>true,'data'=>$cat]);
        exit;
    }

   
    if($accion === 'actualizar'){
        $id = $_POST['id_categoria'] ?? null;
        $nombre = trim($_POST['nombre_categoria'] ?? '');
        if(!$id || !$nombre){ echo json_encode(['error'=>'Datos incompletos']); exit; }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM categorias 
            WHERE id_usuario=? AND LOWER(nombre_categoria)=LOWER(?) AND id_categoria<>?
        ");
        $stmt->execute([$id_usuario,$nombre,$id]);
        if($stmt->fetchColumn() > 0){
            echo json_encode(['error'=>'Ya existe otra categoría con ese nombre']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE categorias SET nombre_categoria=? WHERE id_categoria=? AND id_usuario=?");
        $stmt->execute([$nombre,$id,$id_usuario]);
        echo json_encode(['success'=>true,'message'=>'Categoría actualizada']);
        exit;
    }

    
    if($accion === 'borrar'){
        $id = $_POST['id_categoria'] ?? null;
        if(!$id){ echo json_encode(['error'=>'ID requerido']); exit; }

        $stmt = $pdo->prepare("UPDATE categorias SET id_estado=6 WHERE id_categoria=? AND id_usuario=?");
        $stmt->execute([$id,$id_usuario]);
        echo json_encode(['success'=>true,'message'=>'Categoría ocultada']);
        exit;
    }

   
    if($accion === 'restaurar'){
    $id = $_POST['id_categoria'] ?? null;
    if(!$id){ echo json_encode(["error"=>"ID requerido"]); exit; }

    
    $stmt = $pdo->prepare("UPDATE categorias SET id_estado = 2 WHERE id_categoria = ?");
    $stmt->execute([$id]);

    echo json_encode(["success"=>true,"message"=>"Categoría restaurada"]);
    exit;
}

    echo json_encode(['error'=>'Acción no válida']);

} catch(PDOException $e){
    error_log("Error API categorias: ".$e->getMessage());
    http_response_code(500);
    echo json_encode(['error'=>'Error en la base de datos']);
}
?>
