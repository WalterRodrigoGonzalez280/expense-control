<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit;
}

$usuario_id = (int)$_SESSION['usuario_id'];

$search = trim((string)($_GET['search'] ?? ''));
$categoria = (int)($_GET['category'] ?? 0);
$dateFrom = (string)($_GET['date-from'] ?? '');
$dateTo = (string)($_GET['date-to'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $dateFrom = '';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $dateTo = '';
}
$orden = strtolower((string)($_GET['orden'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
$porPagina = 50;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));

$stmt_categorias = $pdo->prepare("
    SELECT id_categoria, nombre_categoria
    FROM categorias
    WHERE id_usuario = 1 OR id_usuario = ?
    ORDER BY nombre_categoria ASC
");
$stmt_categorias->execute([$usuario_id]);
$categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);
$idsCategorias = array_map('intval', array_column($categorias, 'id_categoria'));

$whereSql = "g.usuario_id = ? AND g.id_estado = 2";
$params = [$usuario_id];
if ($idsCategorias) {
    $whereSql .= " AND g.categoria_id IN (" . implode(',', array_fill(0, count($idsCategorias), '?')) . ")";
    $params = array_merge($params, $idsCategorias);
} else {
    $whereSql .= " AND 1 = 0";
}

if ($categoria > 0) {
    $whereSql .= " AND g.categoria_id = ?";
    $params[] = $categoria;
}
if ($dateFrom !== '') {
    $whereSql .= " AND g.fecha_gasto >= ?";
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $whereSql .= " AND g.fecha_gasto <= ?";
    $params[] = $dateTo;
}
if ($search !== '') {
    $whereSql .= " AND g.descripcion LIKE ?";
    $params[] = "%$search%";
}

$stmtResumen = $pdo->prepare("SELECT COUNT(*) AS total_registros, COALESCE(SUM(g.monto), 0) AS total_gastos FROM gastos g WHERE $whereSql");
$stmtResumen->execute($params);
$resumen = $stmtResumen->fetch(PDO::FETCH_ASSOC);
$totalRegistros = (int)($resumen['total_registros'] ?? 0);
$total_gastos = (float)($resumen['total_gastos'] ?? 0);
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
if ($pagina > $totalPaginas) {
    $pagina = $totalPaginas;
}
$offset = ($pagina - 1) * $porPagina;
$ordenSql = $orden === 'asc' ? 'ASC' : 'DESC';

$stmt_gastos_detalle = $pdo->prepare("
    SELECT
        g.id_gasto,
        g.descripcion,
        g.monto,
        g.fecha_gasto,
        g.notas,
        g.categoria_id AS id_categoria,
        c.nombre_categoria
    FROM (
        SELECT g.id_gasto
        FROM gastos g
        WHERE $whereSql
        ORDER BY g.fecha_gasto $ordenSql, g.id_gasto $ordenSql
        LIMIT $porPagina OFFSET $offset
    ) pagina
    INNER JOIN gastos g ON g.id_gasto = pagina.id_gasto
    INNER JOIN categorias c ON c.id_categoria = g.categoria_id
    ORDER BY g.fecha_gasto $ordenSql, g.id_gasto $ordenSql
");
$stmt_gastos_detalle->execute($params);
$gastos = $stmt_gastos_detalle->fetchAll(PDO::FETCH_ASSOC);

function claseCategoria($nombre) {
    return match(strtolower($nombre)) {
        'alimentación' => 'category-food',
        'transporte' => 'category-transport',
        'entretenimiento' => 'category-entertainment',
        'salud' => 'category-health',
        'compras' => 'category-shopping',
        default => 'category-others',
    };
}

function urlResumen(array $overrides = []): string {
    global $search, $categoria, $dateFrom, $dateTo, $orden, $pagina;
    $query = [];
    if ($search !== '') {
        $query['search'] = $search;
    }
    if ($categoria > 0) {
        $query['category'] = $categoria;
    }
    if ($dateFrom !== '') {
        $query['date-from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $query['date-to'] = $dateTo;
    }
    if ($orden === 'asc') {
        $query['orden'] = 'asc';
    }
    if ($pagina > 1) {
        $query['pagina'] = $pagina;
    }
    foreach ($overrides as $clave => $valor) {
        if ($valor === '' || $valor === null) {
            unset($query[$clave]);
        } else {
            $query[$clave] = $valor;
        }
    }
    if (($query['orden'] ?? '') !== 'asc') {
        unset($query['orden']);
    }
    if ((int)($query['pagina'] ?? 1) <= 1) {
        unset($query['pagina']);
    }
    return $query ? '?' . http_build_query($query) : '?';
}
?>

<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resumen de Gastos</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
<link rel="stylesheet" href="../../css/resumen_gastos.css">
<link rel="stylesheet" href="../../css/componentes.css">
<link rel="icon" href="../../assets/img/Logo.png" type="image/png">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
<div class="container">
    <header>
        <p class="folio">Expense Control · Movimientos</p>
        <h1>Resumen de gastos</h1>
    </header>

    <div class="summary-cards">
        <div class="card expenses">
            <div class="card-title">Gastos Totales</div>
            <div id="total-gastos" class="card-amount">$<?= number_format($total_gastos, 2, ',', '.') ?></div>
        </div>
    </div>

    <div class="main-content">
        <div class="filters">
            <div class="filter-group">
                <label for="search"><i data-lucide="search"></i> Buscar</label>
                <input type="text" id="search" value="<?= htmlspecialchars($search) ?>" placeholder="Buscar por descripción...">
            </div>
            <div class="filter-group">
                <label for="category"><i data-lucide="folder"></i> Categoría</label>
                <select id="category">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['id_categoria'] ?>" <?= $categoria === (int)$cat['id_categoria'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nombre_categoria']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="date-from"><i data-lucide="calendar"></i> Desde</label>
                <input type="date" id="date-from" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="filter-group">
                <label for="date-to"><i data-lucide="calendar"></i> Hasta</label>
                <input type="date" id="date-to" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
        </div>

        <div class="expense-list">
            <h2><i data-lucide="list"></i> Lista de Gastos
         <button id="btn-sort" class="btn-sort" data-order="<?= $orden ?>">
        <i data-lucide="arrow-up-down"></i> Ordenar por fecha</button></h2>
            <?php if ($totalRegistros > 0): ?>
                <?php foreach ($gastos as $gasto): ?>
                    <div class="expense-item"
                         data-category-id="<?= $gasto['id_categoria'] ?>"
                         data-description="<?= htmlspecialchars($gasto['descripcion'] ?? '') ?>"
                         data-date="<?= $gasto['fecha_gasto'] ?>">
                        <div class="expense-details">
                            <div class="expense-category <?= claseCategoria($gasto['nombre_categoria']) ?>">
                                <?= htmlspecialchars($gasto['nombre_categoria']) ?>
                            </div>
                            <?php if (!empty($gasto['descripcion'])): ?>
                                <div class="expense-description"><?= htmlspecialchars($gasto['descripcion']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($gasto['notas'])): ?>
                                <div class="expense-notes"><?= htmlspecialchars($gasto['notas']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="expense-date"><?= date('d/m/Y', strtotime($gasto['fecha_gasto'])) ?></div>
                        <div class="expense-amount">$<?= number_format($gasto['monto'], 2, ',', '.') ?></div>
                    </div>
                <?php endforeach; ?>
            <?php if ($totalPaginas > 1): ?>
                <div class="paginacion">
                    <?php if ($pagina > 1): ?>
                        <a class="btn-pagina" href="<?= htmlspecialchars(urlResumen(['pagina' => $pagina - 1])) ?>">← Anterior</a>
                    <?php endif; ?>
                    <span class="pagina-actual">Página <?= $pagina ?> de <?= $totalPaginas ?> (<?= $totalRegistros ?> gastos)</span>
                    <?php if ($pagina < $totalPaginas): ?>
                        <a class="btn-pagina" href="<?= htmlspecialchars(urlResumen(['pagina' => $pagina + 1])) ?>">Siguiente →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php else: ?>
                <div class="no-expenses">
                    <i data-lucide="inbox"></i>
                    <p>No tienes gastos registrados con estos filtros.</p>
                    <a href="cargar_gastos.php" class="btn-ec-primary"><i data-lucide="plus"></i> Cargar un gasto</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="back-button-container">
        <a href="../dashboard.php" class="btn-volver"><i data-lucide="arrow-left"></i> Volver al Dashboard</a>
        <a href="#" id="btn-pdf" class="btn-pdf"><i data-lucide="file-down"></i> Generar PDF</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
<script src="../../js/componentes.js"></script>
<script src="../../js/resumen_gastos.js"></script>
</body>
</html>
