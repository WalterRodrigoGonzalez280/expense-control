<?php
require_once __DIR__ . '/../conexion/conexion.php';

function crearNotificacion($usuario_id, $tipo, $mensaje, $opciones = []) {
    global $pdo;
    try {
     
        if (empty($usuario_id) || empty($tipo) || empty($mensaje)) {
            return false;
        }

       
        $stmtCfg = $pdo->prepare("SELECT notificaciones_app FROM configuraciones_usuario WHERE usuario_id = ?");
        $stmtCfg->execute([$usuario_id]);
        $cfg = $stmtCfg->fetch(PDO::FETCH_ASSOC);

        if ($cfg && !$cfg['notificaciones_app']) {
          
            return false;
        }

       
        $stmt = $pdo->prepare("
            INSERT INTO notificaciones (usuario_id, tipo, mensaje, estado_id)
            VALUES (:usuario_id, :tipo, :mensaje, 1)
        ");
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':tipo' => $tipo,
            ':mensaje' => $mensaje
        ]);

       
        $id = (int)$pdo->lastInsertId();
        return $id > 0 ? $id : true;

    } catch (PDOException $e) {
        error_log("Error creando notificación: " . $e->getMessage());
        return false;
    }
}
