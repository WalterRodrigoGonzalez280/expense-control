<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Categorías</title>
  <link rel="icon" href="../../assets/img/Logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="../../css/editar_categorias.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
</head>
<body id="pagina-categorias" class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
  <div class="container">
    <h1>Categorías personalizadas</h1>
<div class="filter-buttons">
    <a href="crear_categorias.php" class="btn-dashboard">
        <i class="fa-solid fa-file-pen"></i> Crear Categoría
    </a>
    <button id="btnOcultas" class="btn-accion"> <i class="fa-solid fa-eye-slash"></i> Ver Ocultas</button>
    <button id="btnTodos" class="btn-accion"> <i class="fa-solid fa-eye"></i> Ver Todas</button>
    <a href="../dashboard.php" class="btn-dashboard" style="float:right;">
        <i class="fa-solid fa-house"></i> Volver al Dashboard
    </a>
</div>
    <table id="tablaCategorias" class="display">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Fecha de creación</th>
          <th style="display:none;">Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>

  
  
  <div id="modalOverlay"></div>
 <div id="editarModal">
  <h3> Editar categoría</h3>
  <form id="editarForm">
    <input type="hidden" id="catId">
    <div class="form-group">
      <label for="nuevoNombre">Nuevo nombre:</label>
      <input type="text" id="nuevoNombre" placeholder="Nombre de la categoría">
    </div>
    <div class="form-actions">
      <button type="submit" id="guardarCambios" class="btn-accion">Guardar</button>
      <button type="button" id="cancelarEdicion" class="btn-accion" style="background-color: var(--red);">Cancelar</button>
    </div>
  </form>
</div>


  <script src="../../js/crud_categorias_usuario.js"></script>
</body>
</html>
