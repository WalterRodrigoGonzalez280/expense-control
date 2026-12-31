<?php

session_start();

require_once '../../conexion/conexion.php';  
require_once '../../notificaciones/helpers.php';

$esAjax = (isset($_POST['ajax']) && $_POST['ajax'] === '1')
    || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (!isset($_SESSION['usuario_id'])) {
    if ($esAjax) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Tu sesión expiró. Volvé a iniciar sesión.']);
        exit;
    }
    header('Location: ../../login.php');
    exit;
}

$notificacion=false;
$usuario_id = $_SESSION['usuario_id'];
$error_message = '';
$success_message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        
        if (empty($_POST['monto']) || empty($_POST['categoria']) || empty($_POST['fecha_gasto']) || empty($_POST['metodo_pago'])) {
            $error_message = 'Por favor, complete todos los campos obligatorios.';
           
        }
        elseif (!is_numeric($_POST['monto']) || $_POST['monto'] <= 0 || !preg_match('/^\d+(\.\d{2})?$/', $_POST['monto'])) {
            $error_message = 'El monto debe ser un número positivo, no se pueden utilizar letras ni caracteres especiales.';
           
        }
        elseif (strtotime($_POST['fecha_gasto']) === false) {
            $error_message = 'La fecha del gasto no es válida.';
           
        }
        elseif (empty($_POST['categoria']) || !is_numeric($_POST['categoria'])) {
            $error_message = 'Categoría inválida.';
           
        }
        elseif (empty($_POST['metodo_pago']) || !is_numeric($_POST['metodo_pago'])) {
            $error_message = 'Método de pago inválido.';
           
        }
    
        else {

            $monto = (float)$_POST['monto'];
            $categoria_id = (int)$_POST['categoria'];
            $fecha_gasto = $_POST['fecha_gasto'];
            $metodo_pago_id = (int)$_POST['metodo_pago'];
            
            $descripcion = $_POST['descripcion'] ?? ''; 
            $notas = $_POST['notas'] ?? 's';

           
            $sql = "SELECT l.limite_monto, l.fecha_inicio, l.fecha_fin,
                           COALESCE((
                               SELECT SUM(g.monto)
                               FROM gastos g
                               WHERE g.usuario_id = l.usuario_id
                                 AND g.fecha_gasto BETWEEN l.fecha_inicio AND l.fecha_fin
                           ), 0) AS total_gastos
                    FROM limites_mensuales l
                    WHERE l.activo = 1 AND l.usuario_id = ?
                    ORDER BY l.id_limite DESC
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$usuario_id]);
            $limite = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($limite) {
                $total_gastos = $limite['total_gastos'] ?? 0;
                $nuevo_total = $total_gastos + $monto;

    
                if ($nuevo_total > (float)$limite['limite_monto']) {
                    
                    $notificacion=true;
                    $mensaje = "Has superado tu límite mensual de gastos (" .
                               number_format($limite['limite_monto'], 2, ',', '.') . " ARS).";
                    crearNotificacion($usuario_id, 'Límite superado', $mensaje);
                }
                elseif ($nuevo_total >= (float)$limite['limite_monto']) {
                   
                    $notificacion=true;
                    $mensaje = "Has alcanzado tu límite mensual de gastos (" .
                               number_format($limite['limite_monto'], 2, ',', '.') . " ARS).";
                    crearNotificacion($usuario_id, 'Límite alcanzado', $mensaje);
                }
            }

            
            if (empty($error_message)) {
                $sql = "INSERT INTO gastos (usuario_id, monto, categoria_id, fecha_gasto, id_metodo, descripcion, notas, fecha_carga, id_estado) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(),2)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$usuario_id, $monto, $categoria_id, $fecha_gasto, $metodo_pago_id, $descripcion, $notas]);
                if (!$notificacion){     
                $_SESSION['success_message'] = 'Gasto registrado exitosamente';
                }
                else{
                    $_SESSION['success_message'] = 'Gasto registrado, haz alcanzado o superado tu limite, te recomendamos actualizarlo';
                }
            }
        }
        
    
    }
catch (PDOException $e) {
        $error_message = 'Error al registrar el gasto: ' . $e->getMessage();
    } 
        

}

if ($esAjax) {
    header('Content-Type: application/json');
    if (isset($_SESSION['success_message'])) {
        $success_message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        echo json_encode([
            'ok' => true,
            'alerta' => (bool)$notificacion,
            'message' => $success_message
        ]);
        exit;
    }
    echo json_encode([
        'ok' => false,
        'message' => $error_message ?: 'No se pudo registrar el gasto.'
    ]);
    exit;
}

if (isset($_SESSION['success_message'])) {
  
 
    $success_message = $_SESSION['success_message'];
 echo "<script>alert('".htmlspecialchars($success_message)."');</script>";
    unset($_SESSION['success_message']);
    echo "<script>window.location.href = 'cargar_gastos.php';</script>";
    exit;
    
}


if (!empty($error_message)) {
    
    echo "<script>alert('".htmlspecialchars($error_message)."');</script>";
    echo "<script>window.history.back();</script>";
    exit;
  
}