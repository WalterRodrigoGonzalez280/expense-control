<?php
header('Content-Type: application/json');
require_once '../../conexion/conexion.php';
require_once '../../includes/catalogo.php';
session_start();

$usuario_id = $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(["error" => "Solo se permiten peticiones POST"]);
    exit;
}


$accion = $_POST['accion'] ?? null;

try {
    if ($accion === 'listar') {
        $selectBase = "
            SELECT
                u.id,
                u.nombre,
                u.email,
                u.is_active AS correo_activado,
                r.nombre AS rol,
                e.nombre AS estado,
                u.fecha_creacion AS creacion
            FROM usuarios u
            INNER JOIN roles r   ON u.rol_id = r.id_rol
            INNER JOIN estados e ON u.estado_id = e.id_estado
        ";

        // Compatibilidad con llamadas que no usan DataTables: respuesta acotada.
        if (!isset($_POST['draw'])) {
            $stmt = $pdo->prepare("$selectBase WHERE u.id != ? ORDER BY u.id ASC LIMIT 100");
            $stmt->execute([$usuario_id]);
            echo json_encode($stmt->fetchAll());
            exit;
        }

        $columnas = [
            'id'               => ['search' => 'CAST(u.id AS CHAR)', 'order' => 'u.id'],
            'nombre'           => ['search' => 'u.nombre', 'order' => 'u.nombre'],
            'email'            => ['search' => 'u.email', 'order' => 'u.email'],
            'correo_activado'  => ['search' => "IF(u.is_active = 1, 'Sí', 'No')", 'order' => 'u.is_active'],
            'rol'              => ['search' => 'r.nombre', 'order' => 'r.nombre'],
            'estado'           => ['search' => 'e.nombre', 'order' => 'e.nombre'],
            'creacion'         => ['search' => 'u.fecha_creacion', 'order' => 'u.fecha_creacion'],
        ];
        $camposBusqueda = [
            'CAST(u.id AS CHAR)', 'u.nombre', 'u.email',
            "IF(u.is_active = 1, 'Sí', 'No')", 'r.nombre', 'e.nombre', 'u.fecha_creacion',
        ];

        $where = ['u.id != ?'];
        $params = [$usuario_id];
        $necesitaJoin = false;

        $ordenarPor = 'u.id';
        $ordenarData = 'id';
        $columnasPost = $_POST['columns'] ?? [];
        $indiceOrden = $_POST['order'][0]['column'] ?? null;
        if ($indiceOrden !== null && isset($columnasPost[$indiceOrden]['data'])) {
            $dataOrden = $columnasPost[$indiceOrden]['data'];
            if (is_string($dataOrden) && isset($columnas[$dataOrden])) {
                $ordenarPor = $columnas[$dataOrden]['order'];
                $ordenarData = $dataOrden;
            }
        }
        if (in_array($ordenarData, ['rol', 'estado'], true)) {
            $necesitaJoin = true;
        }
        $direccion = strtolower((string)($_POST['order'][0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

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
                if (in_array($data, ['rol', 'estado'], true)) {
                    $necesitaJoin = true;
                }
            }
        }

        $whereSql = implode(' AND ', $where);
        $joinsSql = "
            INNER JOIN roles r   ON u.rol_id = r.id_rol
            INNER JOIN estados e ON u.estado_id = e.id_estado
        ";

        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM usuarios u WHERE u.id != ?");
        $stmtTotal->execute([$usuario_id]);
        $recordsTotal = (int)$stmtTotal->fetchColumn();

        if ($whereSql === 'u.id != ?') {
            $recordsFiltered = $recordsTotal;
        } else {
            $joinCount = $necesitaJoin ? $joinsSql : '';
            $stmtFiltrado = $pdo->prepare("SELECT COUNT(*) FROM usuarios u $joinCount WHERE $whereSql");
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
                SELECT u.id
                FROM usuarios u
                $joinInner
                WHERE $whereSql
                ORDER BY $ordenarPor $direccion, u.id $direccion
                LIMIT $largo OFFSET $inicio
            ) pagina ON pagina.id = u.id
            ORDER BY $ordenarPor $direccion, u.id $direccion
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

        $sqlUsuario = "
            SELECT 
                u.id, 
                u.nombre, 
                u.email, 
                u.is_active AS correo_activado, 
                u.rol_id,
                u.estado_id,
                u.fecha_creacion as creacion
            FROM usuarios u 
            WHERE u.id = ?
        ";
        $stmtUsuario = $pdo->prepare($sqlUsuario);
        $stmtUsuario->execute([$id]);
        $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            echo json_encode(["error" => "Usuario no encontrado"]);
            exit;
        }

        $roles = catalogo_cacheado($pdo, 'roles', "SELECT id_rol, nombre FROM roles ORDER BY nombre");
        $estados = catalogo_cacheado($pdo, 'estados', "SELECT id_estado, nombre FROM estados ORDER BY nombre");

        echo json_encode([
            "success" => true,
            "data" => $usuario,
            "roles" => $roles,
            "estados" => $estados
        ]);
        exit;
    }

    if ($accion === 'obtener_roles_estados') {
        $roles = catalogo_cacheado($pdo, 'roles', "SELECT id_rol, nombre FROM roles ORDER BY nombre");
        $estados = catalogo_cacheado($pdo, 'estados', "SELECT id_estado, nombre FROM estados ORDER BY nombre");

        echo json_encode([
            "success" => true,
            "roles" => $roles,
            "estados" => $estados
        ]);
        exit;
    }

    if ($accion === 'crear') {
        $nombre = $_POST['nombre'] ?? null;
        $email = $_POST['email'] ?? null;
        $contrasena = $_POST['contrasena'] ?? null;
        $is_active = $_POST['is_active'] ?? null;
        $rol_id = $_POST['rol_id'] ?? null;
        $estado_id = $_POST['estado_id'] ?? null;

        if (!$nombre || !$email || !$contrasena || $is_active === null || !$rol_id || !$estado_id) {
            echo json_encode(["error" => "Todos los campos son obligatorios"]);
            exit;
        }

      
        $sqlCheck = "SELECT id FROM usuarios WHERE email = ?";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([$email]);
        
        if ($stmtCheck->rowCount() > 0) {
            echo json_encode(["error" => "El email ya está registrado"]);
            exit;
        }

 
        $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

        $sqlInsert = "
            INSERT INTO usuarios (nombre, email, password, is_active, rol_id, estado_id, fecha_creacion) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ";
        $stmtInsert = $pdo->prepare($sqlInsert);
        $stmtInsert->execute([$nombre, $email, $contrasenaHash, $is_active, $rol_id, $estado_id]);

        echo json_encode(["success" => true, "message" => "Usuario creado exitosamente"]);
        exit;
    }

    if ($accion === 'borrar') {
        $id = $_POST['id'] ?? null;
        if (!$id) {
            echo json_encode(["error" => "ID requerido"]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE usuarios SET estado_id = ? WHERE id = ?");
        $stmt->execute([5, $id]);
        echo json_encode(["success" => true]);
        exit;
    }

    if ($accion === 'actualizar') {
        $id = $_POST['id'] ?? null;
        $nombre = $_POST['nombre'] ?? null;
        $email = $_POST['email'] ?? null;
        $correo_activado = $_POST['correo_activado'] ?? null;
        $rol_id = $_POST['rol_id'] ?? null;
        $estado_id = $_POST['estado_id'] ?? null;

        if (!$id || !$nombre || !$email || $correo_activado === null || !$rol_id || !$estado_id) {
            echo json_encode(["error" => "Datos incompletos"]);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE usuarios 
            SET nombre = ?, email = ?, is_active = ?, rol_id = ?, estado_id = ? 
            WHERE id = ?
        ");
        $stmt->execute([$nombre, $email, $correo_activado, $rol_id, $estado_id, $id]);

        echo json_encode(["success" => true]);
        exit;
    }

    echo json_encode(["error" => "Acción no válida"]);
} catch (PDOException $e) {
    error_log("Error en usuarios_api.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Error en la base de datos"]);
}
?>
