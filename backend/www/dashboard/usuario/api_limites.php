<?php
session_start();
header('Content-Type: application/json');
require_once '../../conexion/conexion.php';


if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        "error" => "No autorizado", 
        "session_debug" => $_SESSION,
        "mensaje" => "Debes iniciar sesión primero"
    ]);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];


$accion = $_POST['accion'] ?? null;

try {
    if ($accion === 'listar') {
        $sql = "
            SELECT  
                l.id_limite,
                l.limite_monto as monto, 
                l.fecha_inicio, 
                l.fecha_fin,
                
                l.activo,
                l.usuario_id
            FROM limites_mensuales l
            WHERE l.usuario_id = ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario_id]);
       if( $stmt->rowCount() === 0){
        echo json_encode(["mensaje" => "No hay limites configurados"]);
        exit;
       }
        echo json_encode($stmt->fetchAll());

        exit;
    }

    if ($accion === 'obtener_para_editar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

        $sqlLimite = "
            SELECT 
                l.id_limite,
                l.usuario_id,
                l.limite_monto as monto, 
                l.fecha_inicio, 
                l.fecha_fin,
                
                l.activo
            FROM limites_mensuales l
            WHERE l.id_limite = ? AND l.usuario_id = ?
        ";
        
        $stmtLimite = $pdo->prepare($sqlLimite);
        $stmtLimite->execute([$id, $usuario_id]);
        $Limite = $stmtLimite->fetch(PDO::FETCH_ASSOC);

        if (!$Limite) {
            echo json_encode(["error" => "limite no encontrado"]);
            exit;
        }

        
      

        echo json_encode([
            "success" => true,
            "data" => $Limite
           
        ]);
        exit;
    }

    if ($accion === 'activar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

        $stmtExiste = $pdo->prepare("SELECT 1 FROM limites_mensuales WHERE id_limite = ? AND usuario_id = ?");
        $stmtExiste->execute([$id, $usuario_id]);
        if (!$stmtExiste->fetchColumn()) {
            echo json_encode(["error" => "No se pudo activar el limite o no existe"]);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE limites_mensuales
            SET activo = CASE WHEN id_limite = ? THEN 1 ELSE 0 END
            WHERE usuario_id = ?
        ");
        $stmt->execute([$id, $usuario_id]);
        echo json_encode(["success" => true]);
        exit;
    }
     if ($accion === 'desactivar')
     {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }
        
        $stmt = $pdo->prepare("UPDATE limites_mensuales SET activo =0 WHERE id_limite = ? AND usuario_id = ?");
        $stmt->execute([$id, $usuario_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => true]);
           
            
        } else {
            echo json_encode(["error" => "No se pudo activar el limite o no existe"]);
        }
        exit;
    }

    if ($accion === 'actualizar') {
        $id = $_POST['id'] ?? null;
        $fecha_inicio = $_POST['fecha_inicio'] ?? null;
        $monto = $_POST['monto'] ?? null;
        $fecha_fin = $_POST['fecha_fin'] ?? null;
        
        if($monto <= 0){
            echo json_encode(["error" => "El monto debe ser mayor a cero"]);
            exit;
        }
        elseif( strtotime($fecha_fin) <= strtotime($fecha_inicio)){
            echo json_encode(["error" => "La fecha fin debe ser mayor a la fecha de inicio"]);
            exit;
        }
        elseif($monto > 999999999999999){
            echo json_encode(["error" => "El monto es demasiado grande"]);
            exit;
        }
         $anio_actual = date('Y') . '-01-01';
    if ($fecha_inicio < $anio_actual) {
        echo json_encode(["error" => "La fecha de inicio debe ser del año actual o posterior"]);
        exit;
       
    }
        elseif(!preg_match('/^\d+(\.\d{1,2})?$/', $monto)){
            echo json_encode(["error" => "El formato del monto es inválido"]);
            exit;
        }
        if (!$id || !$monto || !$fecha_inicio || !$fecha_fin ) {
            echo json_encode(["error" => "Datos incompletos"]);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE limites_mensuales 
            SET fecha_inicio = ?, 
                limite_monto = ?, 
                fecha_fin = ?, 
                nombre_periodo = ?
            WHERE id_limite = ? AND usuario_id = ?
        ");
        
        $stmt->execute([
            $fecha_inicio, 
            $monto, 
            $fecha_fin, 
            null, 
            $id, 
            $usuario_id
        ]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["error" => "No se realizaron cambios o el limite no existe"]);
        }
        exit;
    }

    echo json_encode(["error" => "Acción no válida"]);
    
} catch (PDOException $e) {
   
    http_response_code(500);
    echo json_encode([
        "error" => "Error en la base de datos",
        
    ]);
}
?>