<?php
session_start();
header('Content-Type: application/json');
require_once '../../conexion/conexion.php';
require_once '../../includes/catalogo.php';


if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode([
        "error" => "No autorizado", 
        "session_debug" => $_SESSION,
        "mensaje" => "Debes iniciar sesión primero"
    ]);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];


$accion = $_POST['accion'] ?? null;

try {
    if ($accion === 'listar') {
        $selectBase = "
            SELECT
                g.id_gasto,
                c.nombre_categoria AS categoria,
                g.monto,
                g.descripcion,
                m.nombre_metodo AS metodo_pago,
                g.fecha_carga,
                g.fecha_gasto,
                g.notas,
                e.nombre AS estado
            FROM gastos g
            INNER JOIN categorias c ON g.categoria_id = c.id_categoria
            INNER JOIN metodos_pagos m ON g.id_metodo = m.id_metodo
            INNER JOIN estados e ON g.id_estado = e.id_estado
        ";

        // Compatibilidad con llamadas que no usan DataTables: respuesta acotada.
        if (!isset($_POST['draw'])) {
            $stmt = $pdo->prepare("$selectBase WHERE g.usuario_id = ? ORDER BY g.fecha_carga DESC, g.id_gasto DESC LIMIT 100");
            $stmt->execute([$usuario_id]);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        $columnas = [
            'categoria'   => ['search' => 'c.nombre_categoria', 'order' => 'c.nombre_categoria'],
            'monto'       => ['search' => 'CAST(g.monto AS CHAR)', 'order' => 'g.monto'],
            'descripcion' => ['search' => 'g.descripcion', 'order' => 'g.descripcion'],
            'metodo_pago' => ['search' => 'm.nombre_metodo', 'order' => 'm.nombre_metodo'],
            'fecha_carga' => ['search' => 'g.fecha_carga', 'order' => 'g.fecha_carga'],
            'fecha_gasto' => ['search' => 'g.fecha_gasto', 'order' => 'g.fecha_gasto'],
            'notas'       => ['search' => 'g.notas', 'order' => 'g.notas'],
            'estado'      => ['search' => 'e.nombre', 'order' => 'e.nombre'],
        ];
        $camposBusqueda = [
            'c.nombre_categoria', 'CAST(g.monto AS CHAR)', 'g.descripcion', 'm.nombre_metodo',
            'g.fecha_carga', 'g.fecha_gasto', 'g.notas', 'e.nombre',
        ];

        $where = ['g.usuario_id = ?'];
        $params = [$usuario_id];
        $necesitaJoin = false;

        $ordenarPor = 'g.fecha_carga';
        $ordenarData = 'fecha_carga';
        $columnasPost = $_POST['columns'] ?? [];
        $indiceOrden = $_POST['order'][0]['column'] ?? null;
        if ($indiceOrden !== null && isset($columnasPost[$indiceOrden]['data'])) {
            $dataOrden = $columnasPost[$indiceOrden]['data'];
            if (is_string($dataOrden) && isset($columnas[$dataOrden])) {
                $ordenarPor = $columnas[$dataOrden]['order'];
                $ordenarData = $dataOrden;
            }
        }
        if (in_array($ordenarData, ['categoria', 'metodo_pago', 'estado'], true)) {
            $necesitaJoin = true;
        }
        $direccion = strtolower((string)($_POST['order'][0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $busqueda = trim((string)($_POST['search']['value'] ?? ''));
        if ($busqueda !== '') {
            $where[] = '(' . implode(' OR ', array_map(fn($campo) => "$campo LIKE ?", $camposBusqueda)) . ')';
            foreach ($camposBusqueda as $campo) {
                $params[] = "%$busqueda%";
            }
            $necesitaJoin = true;
        }

        if (is_array($columnasPost)) {
            foreach ($columnasPost as $col) {
                $valor = trim((string)($col['search']['value'] ?? ''));
                $data = $col['data'] ?? '';
                if ($valor === '' || !is_string($data) || !isset($columnas[$data])) {
                    continue;
                }
                $where[] = $columnas[$data]['search'] . ' LIKE ?';
                $params[] = "%$valor%";
                if (in_array($data, ['categoria', 'metodo_pago', 'estado'], true)) {
                    $necesitaJoin = true;
                }
            }
        }

        $whereSql = implode(' AND ', $where);
        $joinsSql = "
            INNER JOIN categorias c ON g.categoria_id = c.id_categoria
            INNER JOIN metodos_pagos m ON g.id_metodo = m.id_metodo
            INNER JOIN estados e ON g.id_estado = e.id_estado
        ";

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM gastos g WHERE g.usuario_id = ?");
        $stmtTotal->execute([$usuario_id]);
        $recordsTotal = (int)$stmtTotal->fetchColumn();

        if ($whereSql === 'g.usuario_id = ?') {
            $recordsFiltered = $recordsTotal;
        } else {
            $joinCount = $necesitaJoin ? $joinsSql : '';
            $stmtFiltrado = $pdo->prepare("SELECT COUNT(*) FROM gastos g $joinCount WHERE $whereSql");
            $stmtFiltrado->execute($params);
            $recordsFiltered = (int)$stmtFiltrado->fetchColumn();
        }

        $inicio = max(0, (int)($_POST['start'] ?? 0));
        $largo = (int)($_POST['length'] ?? 10);
        if ($largo <= 0) {
            $largo = 10;
        }
        $largo = min($largo, 100);

        $joinInner = $necesitaJoin ? $joinsSql : '';
        $stmt = $pdo->prepare("
            $selectBase
            INNER JOIN (
                SELECT g.id_gasto
                FROM gastos g
                $joinInner
                WHERE $whereSql
                ORDER BY $ordenarPor $direccion, g.id_gasto $direccion
                LIMIT $largo OFFSET $inicio
            ) pagina ON pagina.id_gasto = g.id_gasto
            ORDER BY $ordenarPor $direccion, g.id_gasto $direccion
        ");
        $stmt->execute($params);

        echo json_encode([
            'draw'            => (int)($_POST['draw'] ?? 0),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $stmt->fetchAll(),
        ]);
        exit;
    }

    if ($accion === 'obtener_para_editar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

        $sqlGasto = "
            SELECT 
                g.id_gasto,
                g.usuario_id,
                g.categoria_id, 
                g.monto, 
                g.descripcion, 
                g.id_metodo,
                g.fecha_carga,
                g.fecha_gasto,
                g.notas
               
            FROM gastos g 
            WHERE g.id_gasto = ? AND g.usuario_id = ?
        ";
        
        $stmtGasto = $pdo->prepare($sqlGasto);
        $stmtGasto->execute([$id, $usuario_id]);
        $gasto = $stmtGasto->fetch(PDO::FETCH_ASSOC);

        if (!$gasto) {
            echo json_encode(["error" => "Gasto no encontrado"]);
            exit;
        }

        
        // Las categorías se modifican desde la app: no conviene cachearlas.
        $categorias = $pdo->query("SELECT id_categoria, nombre_categoria AS nombre FROM categorias ORDER BY nombre_categoria")->fetchAll(PDO::FETCH_ASSOC);
        $metodos = catalogo_cacheado($pdo, 'metodos_edicion', "SELECT id_metodo, nombre_metodo AS nombre FROM metodos_pagos ORDER BY nombre_metodo");


        echo json_encode([
            "success" => true,
            "data" => $gasto,
            "categorias" => $categorias,
            "metodos" => $metodos,
            
        ]);
        exit;
    }

    if ($accion === 'borrar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

       
        $stmtCheckEstado = $pdo->prepare("SELECT id_estado FROM estados WHERE id_estado = ?");
        $stmtCheckEstado->execute([5]);
        
        if (!$stmtCheckEstado->fetch()) {
            echo json_encode(["error" => "Estado 'Eliminado' no existe en la base de datos"]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE gastos SET id_estado = ? WHERE id_gasto = ? AND usuario_id = ?");
        $stmt->execute([5, $id, $usuario_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["error" => "No se pudo eliminar el gasto o no existe"]);
        }
        exit;
    }
if ($accion === 'restaurar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

       

        $stmt = $pdo->prepare("UPDATE gastos SET id_estado = ? WHERE id_gasto = ? AND usuario_id = ?");
        $stmt->execute([2, $id, $usuario_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["error" => "No se pudo eliminar el gasto o no existe"]);
        }
        exit;
    }
    if ($accion === 'actualizar') {
        $id = $_POST['id'] ?? null;
        $categoria_id = $_POST['categoria_id'] ?? null;
        $monto = $_POST['monto'] ?? null;
        $descripcion = $_POST['descripcion'] ?? null;
        $id_metodo = $_POST['id_metodo'] ?? null;
        $fecha_gasto = $_POST['fecha_gasto'] ?? null;
        
        $notas = $_POST['notas'] ?? null;
        
           if (!$id || !$categoria_id || !$monto || !$id_metodo ) {
            echo json_encode(["error" => "Datos incompletos"]);
            exit;
        }
        elseif (!is_numeric($_POST['monto']) || $_POST['monto'] <= 0 || !preg_match('/^\d+(\.\d{2})?$/', $_POST['monto'])) {
           echo json_encode(["error" => 'El monto debe ser un número positivo, no se pueden utilizar letras ni caracteres especiales.']) ;
           exit;
        }
        elseif (strtotime($_POST['fecha_gasto']) === false  || empty($_POST['fecha_gasto'])) {
           echo json_encode(["error"=>'La fecha del gasto no es válida.']) ;
           exit;
        }
        elseif (empty($_POST['categoria_id']) || !is_numeric($_POST['categoria_id'])) {
           echo json_encode(["error" => "Categoría inválida."]) ;
           exit;
        }
        elseif (empty($_POST['id_metodo']) || !is_numeric($_POST['id_metodo'])) {
           echo json_encode(["error" => "metodo de pago inválido."]);
           exit;
        }
       

        $descripcion = ($descripcion === '' || $descripcion === null) ? null : $descripcion;
        $fecha_gasto = ($fecha_gasto === '' || $fecha_gasto === null) ? null : $fecha_gasto;
        $notas = ($notas === '' || $notas === null) ? null : $notas;

        $stmt = $pdo->prepare("
            UPDATE gastos 
            SET categoria_id = ?, monto = ?, descripcion = ?, id_metodo = ?, fecha_gasto = ?, notas = ? 
            WHERE id_gasto = ? AND usuario_id = ?
        ");
        
        $stmt->execute([$categoria_id, $monto, $descripcion, $id_metodo, $fecha_gasto, $notas, $id, $usuario_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["error" => "No se realizaron cambios o el gasto no existe"]);
        }
        exit;
    }

    echo json_encode(["error" => "Acción no válida"]);
    
} catch (PDOException $e) {
    error_log("Error en api_gastos.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "error" => "Error en la base de datos",
        "detalles" => $e->getMessage()
    ]);
}
?>