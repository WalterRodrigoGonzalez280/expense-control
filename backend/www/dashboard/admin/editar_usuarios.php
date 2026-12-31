<?php
require_once __DIR__ . '/../../includes/tema.php';
$paletaClase = clase_paleta(null);
?>
<!DOCTYPE html>
<html lang="es"<?= $paletaClase ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Listado de Usuarios</title>
  <link rel="icon" href="../../assets/img/Logo.png" type="image/png">
   
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="../../css/datatables.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
  <div class="container">
    <h1>Usuarios</h1>

    <div class="filter-buttons">
      <button id="btnAgregar" class="btn-primary">Agregar Usuario</button>
      <button id="btnCancelados">Ver Eliminados</button>
      <button id="btnTodos" class="btn-secondary">Ver Todos</button>
     <button onclick="window.location.href='../dashboard.php'" class="btn-dashboard"> <i class="fa-solid fa-house"></i>Volver al dashboard</button> <!-- Botón cambiar ruta en el futuro -->
    </div>

    <table id="tablaUsuarios" class="display" style="width:100%">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Correo Activado</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>fecha creacion</th>
          <th>Acciones</th>
        </tr>
      </thead>
    </table>
  </div>

  <div id="modalOverlay"></div>

  <div id="editarModal">
    <h3>Editar usuario</h3>
    <form id="editarForm">
      <input type="hidden" id="userId">
      
      <div class="form-group">
        <label for="editNombre">Nombre:</label>
        <input type="text" id="editNombre" required>
      </div>
      
      <div class="form-group">
        <label for="editEmail">Email:</label>
        <input type="email" id="editEmail" readonly>
      </div>
      
      <div class="form-group">
        <label for="editCorreoActivado">Correo Activado:</label>
        <select id="editCorreoActivado" required>
          <option value="0">No</option>
          <option value="1">Sí</option>
        </select>
      </div>
      
      <div class="form-group">
        <label for="editRol">Rol:</label>
        <select id="editRol" required>
          </select>
      </div>
      
      <div class="form-group">
        <label for="editEstado">Estado:</label>
        <select id="editEstado" required>
          </select>
      </div>
      
      <div class="form-actions">
        <button type="button" class="btn-secondary" onclick="cerrarModal()">Cancelar</button>
        <button type="submit" class="btn-primary">Guardar Cambios</button>
      </div>
    </form>
  </div>


  <div id="agregarModal">
  <h3>Agregar nuevo usuario</h3>
  <form id="agregarForm">
    <div class="form-group">
      <label for="nuevoNombre">Nombre:</label>
      <input type="text" id="nuevoNombre" required>
    </div>
    
    <div class="form-group">
      <label for="nuevoEmail">Email:</label>
      <input type="email" id="nuevoEmail" required>
    </div>
    
    <div class="form-group">
      <label for="nuevaContrasena">Contraseña:</label>
      <input type="password" id="nuevaContrasena" required minlength="6">
    </div>
    
    <div class="form-group">
      <label for="nuevoCorreoActivado">Correo Activado:</label>
      <select id="nuevoCorreoActivado" required>
        <option value="0">No</option>
        <option value="1">Sí</option>
      </select>
    </div>
    
    <div class="form-group">
      <label for="nuevoRol">Rol:</label>
      <select id="nuevoRol" required>
      </select>
    </div>
    
    <div class="form-group">
      <label for="nuevoEstado">Estado:</label>
      <select id="nuevoEstado" required>
      </select>
    </div>
    
    <div class="form-actions">
      <button type="button" class="btn-secondary" onclick="cerrarModalAgregar()">Cancelar</button>
      <button type="submit" class="btn-primary">Crear Usuario</button>
    </div>
  </form>
</div>

    <script src="../../js/datatables_usuarios.js"></script>

</body>
</html>