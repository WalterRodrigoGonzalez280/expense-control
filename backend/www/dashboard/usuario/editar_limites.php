<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../../login.php');
    exit;
}
$usuario_id = $_SESSION['usuario_id'];
$sql= "SELECT 
    usuario_id,
    id_estado,
    SUM(monto) as total_gastado,
    COUNT(*) as cantidad_gastos
FROM gastos
WHERE usuario_id = ? and id_estado!=5 
GROUP BY usuario_id, id_estado";
 $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuario_id]);
        $gastos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de Limites</title>
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="../../css/datatables.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="container">
        <h1>Límites</h1>
       <?php
             echo "<h2><strong>gasto actual:</strong> $" . number_format($gastos[0]['total_gastado'] ?? 0, 2) . "</h2>";
        ?>

       
        <div class="filter-buttons">
            <button id="btnEliminados">Ver Inactivos</button>
            <button id="btnTodos" class="btn-secondary">Ver activos</button>
            <a href="../dashboard.php" class="btn-dashboard" style="float:right;">
            <i class="fa-solid fa-house"></i> Volver al Dashboard</a>
          </div>

        <table id="tablaLimites" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>monto</th>
                    <th>fecha inicio</th>
                    <th>fecha fin</th>

                    <th>activo</th>
                   
                    <th>Acciones</th>
                </tr>
            </thead>
        </table>
    </div>

    <div id="modalOverlay"></div>

    <div id="editarModal">
        <h3>Editar límite</h3>
        <form id="editarForm" >
            <input type="hidden" id="limiteId">
            
            <div class="form-group">
    <label for="editMonto">Monto:</label>
    <input type="text" id="editMonto" pattern="^\d+(\.\d{1,2})?$" title="Ingrese un número válido con hasta 2 decimales (ejemplo: 123.45)" required>
       </div>
            
            <div class="form-group">
                <label for="editFechaInicio">Fecha Inicio:</label>
                <input type="date" id="editFechaInicio" required>
            </div>
            
           
            <div class="form-group">
                <label for="editFechaFin">Fecha fin</label>
                <input type="date" id="editFechaFin" required>
            </div>
            
            
         
        
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn-primary">Guardar Cambios</button>
            </div>
        </form>
    </div>

    <script src="../../js/datatables_limites.js"></script>
</body>
</html>