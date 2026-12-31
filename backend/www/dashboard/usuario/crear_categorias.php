<?php session_start();
require_once __DIR__ . '/../../includes/tema.php'; ?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <title>Crear Categorías</title>
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">  
    <link rel="stylesheet" href="../../css/crear_categorias.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="contenedor">
        <p class="folio">Categorías · Nueva</p>
        <h2>Crear categoría personalizada</h2>

        <form id="formCategoria" method="POST">
            <div class="form-group">
                <label>Nombre:</label>
                <input type="text" name="nombre" required>
            </div>

            <div class="form-group">
                <button type="submit">Guardar Categoría</button>
            </div>
        </form>
        <a href="crud_categorias_usuario.php">Ver categorías</a>
        <a href="../dashboard.php"> Volver a dashboard</a>
       
    </div>

    <div id="toast">Mensaje</div>

<script src="../../js/categorias.js"></script>
</body>
</html>
