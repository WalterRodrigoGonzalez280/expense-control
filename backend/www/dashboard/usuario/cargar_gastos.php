<?php
require_once '../../conexion/conexion.php';
require_once '../../notificaciones/helpers.php';
require_once '../../includes/catalogo.php';
    session_start();
require_once __DIR__ . '/../../includes/tema.php';
    if (!isset($_SESSION['usuario_id'])) {     
    header("Location: ../../login/login.php");     
    exit; 
}  
$usuario= $_SESSION['usuario_email'];
$usuario_id = $_SESSION['usuario_id'];



$usuario_id = $_SESSION['usuario_id'];

$consultaCategorias = $pdo->prepare("SELECT id_categoria, nombre_categoria, id_usuario, id_estado
    FROM categorias
    WHERE id_usuario = ? OR id_usuario = 1
");
$consultaCategorias->execute([$usuario_id]);
$categorias = $consultaCategorias->fetchAll(PDO::FETCH_ASSOC);

$categorias = array_values(array_filter($categorias, function($cat) {
    return !in_array((int)$cat['id_estado'], [5, 6]);
}));


$metodos_pago = catalogo_cacheado($pdo, 'metodos_pagos', "SELECT id_metodo, nombre_metodo FROM metodos_pagos");
    ?>
<!DOCTYPE html> 
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>  
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>gastos</title>     
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="../../css/cargar_gastos.css">     
    <link rel="stylesheet" href="../../css/componentes.css">
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">     
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>  

<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div id="gastoModal" class="modal-gastos">     
        <div class="modal-contenido-gastos">         
                
            <p class="folio">Nuevo movimiento</p>
            <h2 class="titulo-gastos">Registro de gastos</h2>          
            
            <form action="validar_gastos.php"  method="post" class="form-gastos">                          
                <div class="grupo-gastos">                 
                    <label for="monto" class="label-gastos">Monto del Gasto:</label>                 
                    <input type="text" name="monto" id="monto" pattern="^\d{1,3}(,\d{3})*(\.\d{2})?$"
                     title="Ejemplo formato: 10,000.50 o 1000.00"
                     class="input-gastos" required placeholder="10,000.00">

                                   
                </div>              

                <div class="grupo-gastos">                 
                    <label for="categoria" class="label-gastos">Categoría:</label>                 
                    <select name="categoria" id="categoria" class="select-gastos" required>                     
                        <option value="">Selecciona una categoría</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= $categoria['id_categoria'] ?>">
                                <?= htmlspecialchars($categoria['nombre_categoria']) ?>
                            </option>
                        <?php endforeach; ?>                                     
                    </select>             
                </div>              

                <div class="grupo-gastos">                 
                    <label for="fecha_gasto" class="label-gastos">Fecha del Gasto:</label>                 
                    <input type="date" name="fecha_gasto" id="fecha_gasto"                         
                           class="input-gastos" value="<?= date('Y-m-d') ?>" required>             
                </div>              

                <div class="grupo-gastos">                 
                    <label for="metodo_pago" class="label-gastos">Método de Pago:</label>                 
                    <select name="metodo_pago" id="metodo_pago" class="select-gastos" required>                     
                        <option value="">Selecciona método de pago</option>
                        <?php foreach ($metodos_pago as $metodo): ?>
                            <option value="<?= $metodo['id_metodo'] ?>">
                                <?= htmlspecialchars($metodo['nombre_metodo']) ?>
                            </option>
                        <?php endforeach; ?>                                                          
                    </select>             
                </div>              

                <div class="grupo-gastos">                 
                    <label for="descripcion" class="label-gastos">Descripción:</label>                 
                    <input type="text" name="descripcion" id="descripcion"                         
                           class="input-gastos" placeholder="Descripción del gasto">             
                </div>              

                <div class="grupo-gastos">                 
                    <label for="notas" class="label-gastos">Notas adicionales:</label>                 
                    <textarea name="notas" id="notas" class="textarea-gastos" rows="2"                            
                              placeholder="Notas opcionales..."></textarea>             
                </div>              

                        
                
                <button type="submit"  class="btn-gastos btn-registrar">Registrar Gasto</button>   
                <button type="button" class="btn-gastos btn-cancelar" onclick="window.location.href='../dashboard.php'">Cerrar</button>      
            </form>     
        </div> 
    </div> 

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
    <script src="../../js/componentes.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="../../js/cargar_gastos.js"></script>
 
</body>  
</html>