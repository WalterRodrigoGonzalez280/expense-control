<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';
require_once '../../notificaciones/helpers.php';

$usuario_id = $_SESSION['usuario_id'];
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errores = [];
    
    $limite_monto = floatval($_POST['limite_monto']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if ( !preg_match('/^\d+(\.\d{2})?$/' ,$limite_monto)) {
        $errores[] = 'Por favor no uses letras o caracteres especiales en el monto límite. Usa solo números con hasta 2 decimales.';
    }
    elseif (empty($fecha_inicio) || empty($fecha_fin)) {
        $errores[] = 'Las fechas de inicio y fin son obligatorias.';
    }
    elseif($limite_monto <= 0 ||$limite_monto > 9999999999999999999.99 || empty($limite_monto) ) {
        $errores[] = 'El monto límite debe ser mayor a cero y menor a 20 digitos.';
    }
    
    $anio_actual = date('Y') . '-01-01';
    if ($fecha_inicio < $anio_actual) {
        $errores[] = 'Solo se pueden registrar límites a partir del año actual.';
    }
    
    elseif (strtotime($fecha_fin) <= strtotime($fecha_inicio)) {
        $errores[] = 'La fecha de fin debe ser posterior a la fecha de inicio.';
    }
    
    if (!empty($errores)) {
        $mensaje =  nl2br(implode("              ", $errores));
        $tipo_mensaje = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            if ($activo == 1) {
                $stmt = $pdo->prepare("UPDATE limites_mensuales SET activo = 0 WHERE activo = 1 AND usuario_id = ?");
                $stmt->execute([$usuario_id]);
            }

            $sql = "INSERT INTO limites_mensuales (nombre_periodo, limite_monto, fecha_inicio, fecha_fin, activo, usuario_id) 
                    VALUES (:nombre_periodo, :limite_monto, :fecha_inicio, :fecha_fin, :activo, :usuario_id)";

            $stmt = $pdo->prepare($sql);
            
            $stmt->execute([
                ':nombre_periodo' => null,
                ':limite_monto' => $limite_monto,
                ':fecha_inicio' => $fecha_inicio,
                ':fecha_fin' => $fecha_fin,
                ':activo' => $activo,
                ':usuario_id' => $usuario_id,
            ]);
            $insertado = $stmt->rowCount() > 0;

            $pdo->commit();

            if ($insertado) {
                $mensaje_notificacion = "Se ha configurado un nuevo límite mensual: ($" . number_format($limite_monto, 2) . ")";
                crearNotificacion($usuario_id, 'Nuevo límite', $mensaje_notificacion);
            }

            $mensaje = 'Límite mensual agregado exitosamente.';
            $tipo_mensaje = 'success';
            $_POST = array();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error al insertar límite: " . $e->getMessage());
            $mensaje = 'Error al guardar el límite mensual. Por favor intenta nuevamente.';
            $tipo_mensaje = 'error';
        }
    }
} ?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>

<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="../../css/limite_mensual.css">
    <link rel="stylesheet" href="../../css/componentes.css">
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">  
    <title>Límite de Gastos</title>
</head>

<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>"<?= !empty($mensaje) ? ' data-toast-msg="' . htmlspecialchars($mensaje) . '" data-toast-type="' . ($tipo_mensaje === 'success' ? 'success' : 'error') . '"' : '' ?>>
    <div class="container">
        <p class="folio">Expense Control · Límites</p>
        <h1>Agregar límite mensual</h1>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
           

             <div class="form-group">
    <label for="limite_monto">Monto límite:</label>
          <input type="text" id="monto" name="limite_monto"
         required>
              </div>

            <div class="form-group">
                <label for="fecha_inicio">Fecha de inicio:</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" required>
            </div>

            <div class="form-group">
                <label for="fecha_fin">Fecha de fin:</label>
                <input type="date" id="fecha_fin" name="fecha_fin" required>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="activo" name="activo" value="1">
                <label for="activo">Marcar como período activo</label>
            </div>

            <button type="submit">Agregar límite</button>
        </form>

        <div class="volver">
            <a href="../dashboard.php"><i data-lucide="arrow-left"></i> Volver al dashboard</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script src="../../js/componentes.js"></script>
</body>

</html>
