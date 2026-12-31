<?php
function obtenerUsuario($pdo, $email) {
    $stmt = $pdo->prepare("SELECT id, nombre, email, password, rol_id, is_active, token, intentos_fallidos, bloqueado_hasta 
                           FROM usuarios 
                           WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function actualizarIntentosUsuario($pdo, $email, $incrementar = true) {
    if ($incrementar) {
        $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE email = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios SET intentos_fallidos = 0 WHERE email = ?");
    }
    $stmt->execute([$email]);
}

function usuarioBloqueado($usuario) {
    if (empty($usuario['bloqueado_hasta'])) return false;

    $tiempo_actual = time();
    $bloqueado_hasta = strtotime($usuario['bloqueado_hasta']);

    return $tiempo_actual < $bloqueado_hasta;
}

function bloquearUsuario($pdo, $email, $tiempo_bloqueo) {
    $fecha_bloqueo = date('Y-m-d H:i:s', time() + ($tiempo_bloqueo * 60));
    $stmt = $pdo->prepare("UPDATE usuarios SET bloqueado_hasta = ?, intentos_fallidos = 0 WHERE email = ?");
    $stmt->execute([$fecha_bloqueo, $email]);
}
?>
