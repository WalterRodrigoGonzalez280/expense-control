<?php
require_once "../../conexion/conexion.php";
require_once __DIR__ . '/../../includes/tema.php';
$paletaClase = clase_paleta($pdo ?? null);
?>
<!DOCTYPE html>
<html lang="es"<?= $paletaClase ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Categorías</title>
<link rel="icon" href="../../assets/img/Logo.png" type="image/png">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="../../css/crud_categorias.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
<div class="container">
<h1>Categorías</h1>

<div class="filter-buttons">
<button id="btnAgregar" class="btn-primary"><i class="fa-solid fa-plus"></i> Agregar Categoría</button>
<button id="btnEliminadas" class="btn-accion">Ver Eliminadas</button>
<button id="btnTodos" class="btn-accion">Ver Todas</button>
<a href="../dashboard.php" class="btn-dashboard" style="float:right;">
  <i class="fa-solid fa-house"></i> Volver al Dashboard</a>
</div>

<table id="tablaCategorias" class="display" style="width:100%">
<thead>
<tr>
<th>ID</th>
<th>Nombre</th>
<th>Fecha Creación</th>
<th>Estado</th>
<th>Acciones</th>
</tr>
</thead>
</table>
</div>

<div id="modalOverlay"></div>


<div id="editarModal">
<h3>Editar categoría</h3>
<form id="editarForm">
<input type="hidden" id="catId">
<div class="form-group">
<label for="editNombre">Nombre:</label>
<input type="text" id="editNombre" required>
</div>
<div class="form-group">
<label for="editEstado">Estado:</label>
<select id="editEstado" required></select>
</div>
<div class="form-actions">
<button type="button" class="btn-secondary" onclick="cerrarModal()">Cancelar</button>
<button type="submit" class="btn-primary">Guardar Cambios</button>
</div>
</form>
</div>

<div id="agregarModal">
<h3>Agregar nueva categoría</h3>
<form id="agregarForm">
<div class="form-group">
<label for="nuevoNombre">Nombre:</label>
<input type="text" id="nuevoNombre" required>
</div>
<div class="form-group">
<label for="nuevoEstado">Estado:</label>
<select id="nuevoEstado" required></select>
</div>
<div class="form-actions">
<button type="button" class="btn-secondary" onclick="cerrarModalAgregar()">Cancelar</button>
<button type="submit" class="btn-primary">Crear Categoría</button>
</div>
</form>
</div>

<script src="../../js/crud_categorias.js"></script>
</body>
</html>
